<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDataObjectRequest;
use App\Models\DataObject;
use App\Models\DataType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DataObjectController extends Controller
{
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

    public function create(Request $request): View
    {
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
        ]);
    }

    public function store(StoreDataObjectRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $dataType = DataType::query()
            ->with('properties')
            ->findOrFail($validated['data_type_id']);
        $submittedData = $validated['data'] ?? [];
        $data = $dataType->properties
            ->mapWithKeys(fn ($property): array => [
                $property->name => $submittedData[$property->name] ?? null,
            ])
            ->all();

        $dataType->objects()->create([
            'display_name' => $validated['display_name'],
            'data' => $data,
            'created_by' => $request->user()->getAuthIdentifier(),
        ]);

        return to_route('dataobjects.index', ['data_type' => $dataType])
            ->with('status', __('Data object created successfully.'));
    }

    public function show(DataObject $dataObject): View
    {
        $dataObject->load('dataType.properties');

        return view('dataobjects.show', [
            'dataObject' => $dataObject,
        ]);
    }
}
