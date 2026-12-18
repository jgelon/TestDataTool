<?php

namespace App\Http\Controllers;

use App\Actions\DataObjects\DeleteImportedObjects;
use App\Actions\Imports\ImportFileException;
use App\Actions\Imports\ProcessCsvImportChunk;
use App\Jobs\RunCsvImport;
use App\Actions\Imports\StartCsvImport;
use App\Models\DataObjectImport;
use App\Models\DataType;
use App\Models\DataTypeProperty;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Mass import of data objects from a CSV file, in steps: choose the data type and upload the
 * file, link the columns to properties, then follow the import while it runs.
 */
class DataObjectImportController extends Controller
{
    use AuthorizesRequests;

    /** Step 1: the data type and the file. */
    public function create(Request $request): View
    {
        $this->authorize('dataobject.create');

        $validated = $request->validate([
            'data_type' => ['sometimes', 'integer'],
        ]);

        return view('dataobjects.import.create', [
            'dataTypes' => DataType::query()->orderBy('display_name')->get(),
            'selectedDataType' => $validated['data_type'] ?? null,
            'maxFileKb' => config('import.max_file_kb'),
            'maxRows' => config('import.max_rows'),
            'recent' => DataObjectImport::query()
                ->with('dataType')
                ->where('user_id', $request->user()->id)
                ->where('status', '!=', DataObjectImport::UPLOADED)
                ->latest('id')
                ->limit(5)
                ->get(),
        ]);
    }

    public function store(Request $request, StartCsvImport $startCsvImport): RedirectResponse
    {
        $this->authorize('dataobject.create');

        $validated = $request->validate([
            'data_type_id' => ['required', 'integer', Rule::exists('data_types', 'id')],
            'file' => ['required', 'file', 'mimes:csv,txt,tsv', 'max:'.config('import.max_file_kb')],
            'has_header' => ['nullable', 'boolean'],
        ]);

        try {
            $import = $startCsvImport->handle(
                $request->file('file'),
                DataType::query()->findOrFail($validated['data_type_id']),
                $request->boolean('has_header'),
                $request->user(),
            );
        } catch (ImportFileException $exception) {
            throw ValidationException::withMessages(['file' => [$exception->getMessage()]]);
        }

        return to_route('dataobjects.import.mapping', $import);
    }

    /** Step 2: link the columns of the file to the properties of the data type. */
    public function mapping(Request $request, DataObjectImport $import): View|RedirectResponse
    {
        $this->authorizeImport($request, $import);

        if ($import->status !== DataObjectImport::UPLOADED) {
            return to_route('dataobjects.import.show', $import);
        }

        $dataType = $import->dataType()->with('properties')->firstOrFail();

        return view('dataobjects.import.mapping', [
            'import' => $import,
            'dataType' => $dataType,
            'columns' => $this->columns($import),
            'suggestions' => $this->suggestions($import, $dataType),
        ]);
    }

    public function saveMapping(Request $request, DataObjectImport $import): RedirectResponse
    {
        $this->authorizeImport($request, $import);
        abort_unless($import->status === DataObjectImport::UPLOADED, 404);

        $dataType = $import->dataType()->with('properties')->firstOrFail();
        $allowed = $dataType->properties->map(fn (DataTypeProperty $property): string => 'property:'.$property->name)
            ->prepend('display_name')->all();

        $validated = $request->validate([
            'mapping' => ['required', 'array'],
            'mapping.*' => ['nullable', 'string', Rule::in($allowed)],
        ]);

        $mapping = [];

        foreach (range(0, $import->column_count - 1) as $column) {
            $mapping[$column] = (string) ($validated['mapping'][$column] ?? '');
        }

        $this->assertMappingIsComplete($mapping, $dataType);

        $import->forceFill(['mapping' => $mapping, 'status' => DataObjectImport::RUNNING])->save();

        if (RunCsvImport::enabled()) {
            $import->forceFill(['queued_at' => now()])->save();
            RunCsvImport::dispatch($import->id);
        }

        return to_route('dataobjects.import.show', $import);
    }

    /** Step 3: progress and result. */
    public function show(Request $request, DataObjectImport $import): View|RedirectResponse
    {
        $this->authorizeImportAccess($request, $import);

        $isOwner = $import->user_id === $request->user()->id;

        if ($import->status === DataObjectImport::UPLOADED) {
            // Only the person who uploaded the file can link its columns.
            return $isOwner ? to_route('dataobjects.import.mapping', $import) : to_route('admin.imports.show', $import);
        }

        return view('dataobjects.import.show', [
            'import' => $import->load('dataType'),
            'isOwner' => $isOwner,
            'progress' => $import->progress(),
            'remaining' => $import->isCompleted() ? $import->objects()->count() : 0,
        ]);
    }

    /**
     * The progress, to follow an import that a queue worker is running. Changes nothing.
     */
    public function progress(Request $request, DataObjectImport $import): JsonResponse
    {
        $this->authorizeImportAccess($request, $import);

        return response()->json($import->progress());
    }

    /**
     * Imports the next batch. The page calls this again and again while it shows the progress;
     * without JavaScript the button on the page does the same.
     */
    public function process(Request $request, DataObjectImport $import, ProcessCsvImportChunk $processChunk): JsonResponse|RedirectResponse
    {
        $this->authorizeImportAccess($request, $import);
        abort_if($import->status === DataObjectImport::UPLOADED, 404);

        $import = $processChunk->handle($import);

        if ($request->expectsJson()) {
            return response()->json($import->progress());
        }

        return to_route('dataobjects.import.show', $import);
    }

    /**
     * Undoes a finished import by deleting the objects it created (not the ones somebody claimed since).
     */
    public function destroyObjects(Request $request, DataObjectImport $import, DeleteImportedObjects $deleteImportedObjects): RedirectResponse
    {
        $this->authorizeImport($request, $import);
        $this->authorize('dataobject.bulk_delete');
        abort_unless($import->isCompleted(), 404);

        $result = $deleteImportedObjects->handle($import, $request->user());

        $message = trans_choice('{0} No objects were deleted.|{1} :count imported object was deleted.|[2,*] :count imported objects were deleted.', $result['deleted']);

        if ($result['skipped'] > 0) {
            $message .= ' '.trans_choice('{1} :count object was kept because it is claimed.|[2,*] :count objects were kept because they are claimed.', $result['skipped']);
        }

        return to_route('dataobjects.import.show', $import)->with('status', $message);
    }

    /**
     * The rows that were skipped, as a CSV file with the reason added, to fix and import again.
     */
    public function skipped(Request $request, DataObjectImport $import): StreamedResponse
    {
        $user = $request->user();

        abort_unless(
            $user->can('admin.import.read') || ($user->can('dataobject.create') && $import->user_id === $user->id),
            404,
        );
        abort_unless($import->hasSkippedFile(), 404);

        $name = Str::slug(pathinfo($import->original_name, PATHINFO_FILENAME)) ?: 'import';

        return Storage::disk('local')->download($import->failed_file_path, $name.'-skipped.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Administrators who may manage imports can follow and carry on any import, to restart a stalled one.
     */
    private function authorizeImportAccess(Request $request, DataObjectImport $import): void
    {
        if ($request->user()->can('admin.import.manage')) {
            return;
        }

        $this->authorizeImport($request, $import);
    }

    private function authorizeImport(Request $request, DataObjectImport $import): void
    {
        $this->authorize('dataobject.create');

        // An import belongs to the person who uploaded the file.
        abort_unless($import->user_id === $request->user()->id, 404);
    }

    /**
     * What the mapping page shows for every column: its number, its name (when the file has a
     * header row) and a few example values.
     *
     * @return list<array{index: int, name: string|null, examples: list<string>}>
     */
    private function columns(DataObjectImport $import): array
    {
        return collect(range(0, $import->column_count - 1))
            ->map(fn (int $index): array => [
                'index' => $index,
                'name' => ($import->headers[$index] ?? null) !== '' ? ($import->headers[$index] ?? null) : null,
                'examples' => collect($import->preview)
                    ->map(fn (array $row): string => (string) ($row[$index] ?? ''))
                    ->filter(fn (string $value): bool => $value !== '')
                    ->values()
                    ->all(),
            ])
            ->all();
    }

    /**
     * A first guess for every column, from the header: the name or label of a property, or "name" for the object name.
     *
     * @return array<int, string>
     */
    private function suggestions(DataObjectImport $import, DataType $dataType): array
    {
        $suggestions = [];
        $taken = [];

        foreach ($import->headers ?? [] as $index => $header) {
            $needle = $this->simplify($header);

            if ($needle === '') {
                continue;
            }

            $target = null;

            if (in_array($needle, ['name', 'displayname', 'objectname', 'naam'], true) && ! in_array('display_name', $taken, true)) {
                $target = 'display_name';
            } else {
                $property = $dataType->properties->first(fn (DataTypeProperty $property): bool => in_array($needle, [$this->simplify($property->name), $this->simplify($property->display_name)], true));

                if ($property !== null) {
                    $target = 'property:'.$property->name;
                }
            }

            if ($target !== null && ! in_array($target, $taken, true)) {
                $suggestions[$index] = $target;
                $taken[] = $target;
            }
        }

        return $suggestions;
    }

    private function simplify(string $text): string
    {
        return strtolower(preg_replace('/[^a-z0-9]+/i', '', $text) ?? '');
    }

    /**
     * @param  array<int, string>  $mapping
     *
     * @throws ValidationException
     */
    private function assertMappingIsComplete(array $mapping, DataType $dataType): void
    {
        $targets = array_filter($mapping, fn (string $target): bool => $target !== '');
        $errors = [];

        foreach (array_count_values($targets) as $target => $count) {
            if ($count > 1) {
                $errors[] = $target === 'display_name'
                    ? __('Only one column can be used for the name of the object.')
                    : __('The property :property is linked to more than one column.', ['property' => $dataType->properties->firstWhere('name', substr($target, 9))?->display_name]);
            }
        }

        if (! in_array('display_name', $targets, true)) {
            $errors[] = __('Choose the column that holds the name of the object.');
        }

        foreach ($dataType->properties->where('required', true) as $property) {
            if (! in_array('property:'.$property->name, $targets, true)) {
                $errors[] = __('The property :property is required, so a column must be linked to it.', ['property' => $property->display_name]);
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(['mapping' => $errors]);
        }
    }
}
