<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Audit\RecordAudit;
use App\Actions\DataObjects\CreateDataObject;
use App\Actions\DataObjects\ImportDataObjects;
use App\Actions\DataObjects\UpdateDataObject;
use App\Http\Controllers\Controller;
use App\Http\Requests\DataObjectRequest;
use App\Http\Resources\DataObjectResource;
use App\Http\Resources\DataObjectSummaryResource;
use App\Http\Resources\ImportResultResource;
use App\Models\DataObject;
use App\Models\DataType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Permissions are enforced by the route middleware (see routes/api.php).
 */
class DataObjectController extends Controller
{
    private const DEFAULT_PER_PAGE = 25;

    /**
     * Lists objects without their values; use the search to find objects by value.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'data_type' => ['sometimes', 'integer', 'exists:data_types,id'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $dataObjects = DataObject::query()
            ->with('claim')
            ->when(isset($validated['data_type']), fn ($query) => $query->where('data_type_id', $validated['data_type']))
            ->latest()
            ->orderByDesc('id')
            ->paginate($validated['per_page'] ?? self::DEFAULT_PER_PAGE)
            ->withQueryString();

        return DataObjectSummaryResource::collection($dataObjects);
    }

    public function show(DataObject $dataObject): DataObjectResource
    {
        return new DataObjectResource($dataObject);
    }

    public function store(DataObjectRequest $request, CreateDataObject $createDataObject): DataObjectResource
    {
        $validated = $request->validated();
        $dataType = DataType::query()
            ->with('properties')
            ->findOrFail($validated['data_type_id']);

        return new DataObjectResource($createDataObject->handle(
            $dataType,
            $validated['display_name'],
            $validated['data'] ?? [],
            $request->user(),
        ));
    }

    /**
     * Creates many objects of one data type in one request, from a JSON array.
     *
     * Every object is validated like a single object is. Objects that are not valid are skipped and
     * reported with their position, the others are created, so a response with some failures still
     * has the rest created. At most 1000 objects per request (`IMPORT_API_MAX_OBJECTS`).
     */
    public function import(Request $request, ImportDataObjects $importDataObjects, RecordAudit $recordAudit): ImportResultResource
    {
        $validated = $request->validate([
            'data_type_id' => ['required', 'integer', 'exists:data_types,id'],
            'objects' => ['required', 'array', 'min:1', 'max:'.config('import.api_max_objects')],
            'objects.*' => ['array'],
            'objects.*.display_name' => ['nullable'],
            'objects.*.data' => ['nullable', 'array'],
        ]);

        $dataType = DataType::query()->with('properties')->findOrFail($validated['data_type_id']);
        $results = $importDataObjects->handle($dataType, array_values($validated['objects']), $request->user());

        $created = collect($results)->where('status', 'created')->count();
        $failed = count($results) - $created;

        $recordAudit->handle('dataobject.imported', $dataType, ['created' => $created, 'failed' => $failed]);

        return new ImportResultResource([
            'total' => count($results),
            'created' => $created,
            'failed' => $failed,
            'results' => collect($results)
                ->map(fn (array $result, int $index): array => ['index' => $index] + $result)
                ->values()
                ->all(),
        ]);
    }

    public function update(DataObjectRequest $request, DataObject $dataObject, UpdateDataObject $updateDataObject): DataObjectResource
    {
        abort_unless($dataObject->valuesVisibleTo($request->user()), 403);

        $validated = $request->validated();

        return new DataObjectResource(
            $updateDataObject->handle($dataObject, $validated['display_name'], $validated['data'] ?? [])
        );
    }
}
