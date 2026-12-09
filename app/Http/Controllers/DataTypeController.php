<?php

namespace App\Http\Controllers;

use App\Enums\ControlType;
use App\Enums\StorageType;
use App\Http\Requests\DataTypeRequest;
use App\Models\DataType;
use App\Models\DataTypeProperty;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DataTypeController extends Controller
{
    use AuthorizesRequests;
    
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('datatypes.index', [
            'dataTypes' => DataType::all(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        $this->authorize('datatype.create');

        return $this->form();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(DataTypeRequest $request): RedirectResponse
    {
        $this->authorize('datatype.create');
        
        $validated = $request->validated();

        DB::transaction(function () use ($request, $validated): void {
            $dataType = DataType::create([
                'name' => $validated['name'],
                'display_name' => $validated['display_name'],
                'is_active' => $validated['is_active'] ?? true,
                'description' => $validated['description'] ?? null,
                'created_by' => $request->user()->getAuthIdentifier(),
            ]);

            $this->syncProperties($dataType, $validated['properties']);
        });

        return to_route('datatypes.index')->with('status', __('Data type created successfully.'));
    }

    /**
     * Display the specified resource.
     */
    public function show(DataType $datatype)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(DataType $datatype): View
    {
        $this->authorize('datatype.edit');

        return $this->form($datatype);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(DataTypeRequest $request, DataType $datatype): RedirectResponse
    {
        $this->authorize('datatype.edit');
        
        $validated = $request->validated();

        DB::transaction(function () use ($datatype, $validated): void {
            $datatype->update([
                'name' => $validated['name'],
                'display_name' => $validated['display_name'],
                'is_active' => $validated['is_active'] ?? $datatype->is_active,
                'description' => $validated['description'] ?? null,
            ]);

            $this->syncProperties($datatype, $validated['properties']);
        });

        return to_route('datatypes.index')->with('status', __('Data type updated successfully.'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(DataType $datatype): RedirectResponse
    {
        $this->authorize('datatype.delete');

        $datatype->delete();

        return to_route('datatypes.index')->with('status', __('Data type deleted successfully.'));
    }

    private function form(?DataType $dataType = null): View
    {
        $defaultProperty = [
            'name' => '',
            'display_name' => '',
            'storage_type' => StorageType::STRING->value,
            'control_type' => ControlType::TEXTBOX->value,
            'required' => false,
            'searchable' => true,
            'sortable' => false,
            'unique_value' => false,
            'masked' => false,
            'options' => [],
        ];
        $existingProperties = $dataType === null
            ? [$defaultProperty]
            : $dataType->properties->map(fn (DataTypeProperty $property): array => [
                'id' => $property->id,
                'name' => $property->name,
                'display_name' => $property->display_name,
                'storage_type' => $property->storage_type->value,
                'control_type' => $property->control_type->value,
                'required' => $property->required,
                'searchable' => $property->searchable,
                'sortable' => $property->sortable,
                'unique_value' => $property->unique_value,
                'masked' => $property->masked,
                'options' => $property->options ?? [],
            ])->all();
        $initialProperties = old('properties', $existingProperties);

        if (! is_array($initialProperties) || $initialProperties === []) {
            $initialProperties = [$defaultProperty];
        }

        return view('datatypes.form', [
            'dataType' => $dataType,
            'controlTypes' => ControlType::cases(),
            'storageTypes' => StorageType::cases(),
            'initialProperties' => array_values($initialProperties),
        ]);
    }

    private function syncProperties(DataType $dataType, array $properties): void
    {
        $properties = array_values($properties);
        $propertyIds = array_filter(array_column($properties, 'id'));

        $dataType->properties()->whereNotIn('id', $propertyIds)->delete();

        foreach ($dataType->properties()->whereIn('id', $propertyIds)->get() as $existingProperty) {
            $existingProperty->update(['name' => 'editing-'.Str::uuid()]);
        }

        foreach ($properties as $sortOrder => $property) {
            $attributes = $this->propertyAttributes($property, $sortOrder);
            $propertyId = $property['id'] ?? null;

            if ($propertyId !== null) {
                $dataType->properties()
                    ->whereKey($propertyId)
                    ->firstOrFail()
                    ->update($attributes);

                continue;
            }

            $dataType->properties()->create($attributes);
        }
    }

    private function propertyAttributes(array $property, int $sortOrder): array
    {
        $hasOptions = in_array($property['control_type'], [
            ControlType::DROPDOWN->value,
            ControlType::RADIO->value,
        ], true);

        return [
            'name' => $property['name'],
            'display_name' => $property['display_name'],
            'storage_type' => $property['storage_type'],
            'control_type' => $property['control_type'],
            'required' => $property['required'] ?? false,
            'searchable' => $property['searchable'] ?? true,
            'sortable' => $property['sortable'] ?? false,
            'unique_value' => $property['unique_value'] ?? false,
            'masked' => $property['masked'] ?? false,
            'options' => $hasOptions && ($property['options'] ?? []) !== []
                ? $property['options']
                : null,
            'sort_order' => $sortOrder,
        ];
    }
}
