<?php

namespace App\Http\Controllers;

use App\Models\DataType;
use Illuminate\Http\Request;

class DataTypeController extends Controller
{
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
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(DataType $dataType)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(DataType $dataType)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, DataType $dataType)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(DataType $dataType)
    {
        //
    }
}
