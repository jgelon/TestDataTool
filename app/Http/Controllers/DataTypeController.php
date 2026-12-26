<?php

namespace App\Http\Controllers;

use App\Actions\DataTypes\CreateDataType;
use App\Actions\DataTypes\DataTypeHasClaims;
use App\Actions\DataTypes\DeleteDataType;
use App\Actions\DataTypes\UpdateDataType;
use App\Enums\ControlType;
use App\Enums\StorageType;
use App\Http\Requests\DataTypeRequest;
use App\Models\DataType;
use App\Models\DataTypeProperty;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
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
    public function store(DataTypeRequest $request, CreateDataType $createDataType): RedirectResponse
    {
        $this->authorize('datatype.create');

        $createDataType->handle($request->validated(), $request->user());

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
        $this->authorize('datatype.update');

        return $this->form($datatype);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(DataTypeRequest $request, DataType $datatype, UpdateDataType $updateDataType): RedirectResponse
    {
        $this->authorize('datatype.update');

        $updateDataType->handle($datatype, $request->validated());

        return to_route('datatypes.index')->with('status', __('Data type updated successfully.'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(DataType $datatype, DeleteDataType $deleteDataType): RedirectResponse
    {
        $this->authorize('datatype.delete');

        try {
            $deleteDataType->handle($datatype);
        } catch (DataTypeHasClaims $exception) {
            return to_route('datatypes.index')->with('error', $exception->getMessage());
        }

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
            'show_in_results' => true,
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
                'show_in_results' => $property->show_in_results,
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
}
