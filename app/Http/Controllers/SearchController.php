<?php

namespace App\Http\Controllers;

use App\Models\DataObject;
use App\Models\DataType;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function index(Request $request): View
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

        return view('search.index', [
            'dataTypes' => $dataTypes,
            'selectedDataType' => $selectedDataType,
            'dataObject' => null,
        ]);
    }

    public function find(Request $request)
    {
        ///TODO: validate the search query

        $query = $request->input('query');

        // Perform your search logic here, e.g., querying the database
        // For demonstration purposes, let's assume you have a model called "DataObject"
        $results = DataObject::where('name', 'like', '%'.$query.'%')->get();

        return view('search.results', compact('results', 'query'));
    }
}
