<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class SearchController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        return view('search.index');
    }

    public function search(Request $request)
    {
        $query = $request->input('query');

        // Perform your search logic here, e.g., querying the database
        // For demonstration purposes, let's assume you have a model called "DataObject"
        $results = DataObject::where('name', 'like', '%' . $query . '%')->get();

        return view('search.results', compact('results', 'query'));
    }
}
