<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\DataTypes\CreateDataType;
use App\Actions\DataTypes\DataTypeHasClaims;
use App\Actions\DataTypes\DeleteDataType;
use App\Actions\DataTypes\UpdateDataType;
use App\Http\Controllers\Controller;
use App\Http\Requests\DataTypeRequest;
use App\Http\Resources\DataTypeResource;
use App\Models\DataType;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Permissions are enforced by the route middleware (see routes/api.php).
 */
class DataTypeController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return DataTypeResource::collection(
            DataType::query()->with('properties')->orderBy('display_name')->orderBy('id')->get()
        );
    }

    public function show(DataType $datatype): DataTypeResource
    {
        return new DataTypeResource($datatype->load('properties'));
    }

    public function store(DataTypeRequest $request, CreateDataType $createDataType): DataTypeResource
    {
        $dataType = $createDataType->handle($request->validated(), $request->user());

        return new DataTypeResource($dataType->load('properties'));
    }

    public function update(DataTypeRequest $request, DataType $datatype, UpdateDataType $updateDataType): DataTypeResource
    {
        $dataType = $updateDataType->handle($datatype, $request->validated());

        return new DataTypeResource($dataType->load('properties'));
    }

    public function destroy(DataType $datatype, DeleteDataType $deleteDataType): Response
    {
        try {
            $deleteDataType->handle($datatype);
        } catch (DataTypeHasClaims $exception) {
            abort(409, $exception->getMessage());
        }

        return response()->noContent();
    }
}
