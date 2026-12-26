<?php

namespace App\Http\Controllers;

use App\Actions\DataObjects\CreateDataObject;
use App\Actions\DataObjects\UpdateDataObject;
use App\Http\Requests\DataObjectRequest;
use App\Models\DataObject;
use App\Models\DataType;
use App\Support\MaskedDataObject;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DataObjectController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): View
    {
        $this->authorize('dataobject.read');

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
        $this->authorize('dataobject.read');

        $dataObjects = $dataType->objects()
            ->with('claim')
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

    public function store(DataObjectRequest $request, CreateDataObject $createDataObject): RedirectResponse
    {
        $this->authorize('dataobject.create');

        $validated = $request->validated();
        $dataType = DataType::query()
            ->with('properties')
            ->findOrFail($validated['data_type_id']);

        $createDataObject->handle(
            $dataType,
            $validated['display_name'],
            $validated['data'] ?? [],
            $request->user(),
        );

        return to_route('dataobjects.index', ['data_type' => $dataType])
            ->with('status', __('Data object created successfully.'));
    }

    public function edit(DataObject $dataObject): View
    {
        $this->authorize('dataobject.update');
        abort_unless($dataObject->valuesVisibleTo(request()->user()), 403);

        $dataObject->load('dataType.properties');

        return view('dataobjects.form', [
            'dataObject' => $dataObject,
            'dataTypes' => collect(),
            'selectedDataType' => $dataObject->dataType,
        ]);
    }

    public function update(DataObjectRequest $request, DataObject $dataObject, UpdateDataObject $updateDataObject): RedirectResponse
    {
        $this->authorize('dataobject.update');
        abort_unless($dataObject->valuesVisibleTo($request->user()), 403);

        $validated = $request->validated();

        $updateDataObject->handle($dataObject, $validated['display_name'], $validated['data'] ?? []);

        return to_route('dataobjects.show', $dataObject)
            ->with('status', __('Data object updated successfully.'));
    }

    public function show(DataObject $dataObject): View
    {
        $this->authorize('dataobject.read');

        $dataObject->load('dataType.properties');

        $valuesVisible = $dataObject->valuesVisibleTo(request()->user());

        return view('dataobjects.show', [
            'dataObject' => $dataObject,
            'valuesVisible' => $valuesVisible,
            'object' => $valuesVisible
                ? MaskedDataObject::reveal($dataObject, $dataObject->dataType)
                : MaskedDataObject::present($dataObject, $dataObject->dataType),
        ]);
    }
}
