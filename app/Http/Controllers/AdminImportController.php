<?php

namespace App\Http\Controllers;

use App\Actions\Imports\DiscardCsvImport;
use App\Actions\Imports\ImportFileException;
use App\Actions\Imports\ResumeCsvImport;
use App\Models\DataObjectImport;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The imports of everybody: see which ones failed or stalled, resume them, look at the rows that
 * were skipped, and clean up. Imports that are still running normally are only looked at.
 */
class AdminImportController extends Controller
{
    use AuthorizesRequests;

    public const FILTERS = ['all', 'attention', 'running', 'uploaded', 'completed', 'skipped'];

    public function index(Request $request): View
    {
        $this->authorize('admin.import.read');

        $filter = $request->validate(['status' => ['sometimes', Rule::in(self::FILTERS)]])['status'] ?? 'all';

        $imports = DataObjectImport::query()
            ->with(['user', 'dataType'])
            ->when($filter === 'attention', fn ($query) => $query->needingAttention())
            ->when($filter === 'running', fn ($query) => $query->where('status', DataObjectImport::RUNNING))
            ->when($filter === 'uploaded', fn ($query) => $query->where('status', DataObjectImport::UPLOADED))
            ->when($filter === 'completed', fn ($query) => $query->where('status', DataObjectImport::COMPLETED))
            ->when($filter === 'skipped', fn ($query) => $query->where('failed_rows', '>', 0))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.imports.index', [
            'imports' => $imports,
            'filter' => $filter,
            'filters' => self::FILTERS,
            'attentionCount' => DataObjectImport::query()->needingAttention()->count(),
        ]);
    }

    public function show(DataObjectImport $import): View
    {
        $this->authorize('admin.import.read');

        return view('admin.imports.show', [
            'import' => $import->load(['user', 'dataType']),
            'progress' => $import->progress(),
            'timezone' => config('app.timezone'),
        ]);
    }

    /**
     * Carries on a stalled or failed import where it stopped.
     */
    public function resume(Request $request, DataObjectImport $import, ResumeCsvImport $resume): RedirectResponse
    {
        $this->authorize('admin.import.manage');

        try {
            $mode = $resume->handle($import, $request->user());
        } catch (ImportFileException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        if ($mode === ResumeCsvImport::BROWSER) {
            // Nobody else's browser is driving the import, so this one does: the page carries on.
            return to_route('dataobjects.import.show', $import)
                ->with('status', __('The import carries on while this page is open.'));
        }

        return to_route('admin.imports.show', $import)
            ->with('status', __('The import was handed to the queue again.'));
    }

    /**
     * Removes an import and its files. An import that is making progress is left alone.
     */
    public function destroy(Request $request, DataObjectImport $import, DiscardCsvImport $discard): RedirectResponse
    {
        $this->authorize('admin.import.manage');

        if ($import->health() === DataObjectImport::RUNNING) {
            return back()->with('error', __('This import is still running. Wait until it has finished or stalled.'));
        }

        $discard->handle($import, $request->user());

        return to_route('admin.imports.index')->with('status', __('The import was removed.'));
    }
}
