<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\DataObjects\CreateDataObject;
use App\Actions\DataObjects\UpdateDataObject;
use App\Http\Controllers\Controller;
use App\Http\Requests\DataObjectRequest;
use App\Http\Resources\DataObjectResource;
use App\Http\Resources\DataObjectSummaryResource;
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

    public function update(DataObjectRequest $request, DataObject $dataObject, UpdateDataObject $updateDataObject): DataObjectResource
    {
        $validated = $request->validated();

        return new DataObjectResource(
            $updateDataObject->handle($dataObject, $validated['display_name'], $validated['data'] ?? [])
        );
    }
}
