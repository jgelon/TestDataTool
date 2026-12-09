<?php

namespace App\Http\Controllers;

use App\Enums\StorageType;
use App\Http\Requests\DataObjectRequest;
use App\Models\DataObject;
use App\Models\DataType;
use App\Models\DataTypeProperty;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;


class DataObjectController extends Controller
{
    use AuthorizesRequests;
    
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'data_type' => ['sometimes', 'integer'],
        ]);

        $selectedDataType = isset($validated['data_type'])
            ? DataType::query()->findOrFail($validated['data_type'])
            : null;
        $dataTypes = DataType::query()
            ->withCount('objects')
            ->orderBy('display_name')
            ->get();
        $dataObjects = $selectedDataType?->objects()
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('dataobjects.index', [
            'dataTypes' => $dataTypes,
            'selectedDataType' => $selectedDataType,
            'dataObjects' => $dataObjects,
        ]);
    }

    public function list(DataType $dataType): View
    {
        $dataObjects = $dataType->objects()
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('dataobjects.list', [
            'selectedDataType' => $dataType,
            'dataObjects' => $dataObjects,
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('dataobject.create');

        $validated = $request->validate([
            'data_type' => ['sometimes', 'integer'],
        ]);

        $dataTypes = DataType::query()
            ->orderBy('display_name')
            ->get();
        $selectedDataType = isset($validated['data_type'])
            ? DataType::query()->with('properties')->findOrFail($validated['data_type'])
            : null;

        return view('dataobjects.form', [
            'dataTypes' => $dataTypes,
            'selectedDataType' => $selectedDataType,
            'dataObject' => null,
        ]);
    }

    public function store(DataObjectRequest $request): RedirectResponse
    {
        $this->authorize('dataobject.create');

        $validated = $request->validated();
        $dataType = DataType::query()
            ->with('properties')
            ->findOrFail($validated['data_type_id']);

        $dataType->objects()->create([
            'display_name' => $validated['display_name'],
            'data' => $this->objectData($dataType, $validated['data'] ?? []),
            'created_by' => $request->user()->getAuthIdentifier(),
        ]);

        return to_route('dataobjects.index', ['data_type' => $dataType])
            ->with('status', __('Data object created successfully.'));
    }

    public function edit(DataObject $dataObject): View
    {
        $this->authorize('dataobject.update');

        $dataObject->load('dataType.properties');

        return view('dataobjects.form', [
            'dataObject' => $dataObject,
            'dataTypes' => collect(),
            'selectedDataType' => $dataObject->dataType,
        ]);
    }

    public function update(DataObjectRequest $request, DataObject $dataObject): RedirectResponse
    {
        $this->authorize('dataobject.update');

        $validated = $request->validated();
        $dataType = DataType::query()
            ->with('properties')
            ->findOrFail($dataObject->data_type_id);

        $dataObject->update([
            'display_name' => $validated['display_name'],
            'data' => $this->objectData($dataType, $validated['data'] ?? []),
        ]);

        return to_route('dataobjects.show', $dataObject)
            ->with('status', __('Data object updated successfully.'));
    }

    public function show(DataObject $dataObject): View
    {
        $this->authorize('dataobject.view');

        $dataObject->load('dataType.properties');

        return view('dataobjects.show', [
            'dataObject' => $dataObject,
        ]);
    }

    private function objectData(DataType $dataType, array $submittedData): array
    {
        return $dataType->properties
            ->mapWithKeys(function (DataTypeProperty $property) use ($submittedData): array {
                $value = $submittedData[$property->name] ?? null;

                if ($property->storage_type === StorageType::BOOLEAN && $value !== null) {
                    $value = filter_var($value, FILTER_VALIDATE_BOOLEAN);
                }

                return [$property->name => $value];
            })
            ->all();
    }
}
