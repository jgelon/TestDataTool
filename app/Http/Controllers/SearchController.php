<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchRequest;
use App\Models\DataObject;
use App\Models\DataType;
use App\Models\DataTypeProperty;
use App\Support\DataObjectSearch;
use App\Support\ValueMasker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    private const PER_PAGE = 15;

    /**
     * The search window: pick a data type, then enter a value and set filters.
     */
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

        // Values come from the previous attempt, or from the "modify search" link on the results page.
        $term = old('q', $request->query('q'));
        $filters = old('filters', $request->query('filters', []));
        $filters = is_array($filters) ? $filters : [];

        return view('search.index', [
            'dataTypes' => $dataTypes,
            'selectedDataType' => $selectedDataType,
            'filterProperties' => $selectedDataType?->properties->filter->isFilterable()->values() ?? collect(),
            'term' => is_string($term) ? $term : '',
            'filters' => $filters,
        ]);
    }

    /**
     * The results: read-only, filters are changed in the search window.
     */
    public function results(SearchRequest $request): View|RedirectResponse
    {
        $dataType = DataType::query()
            ->with('properties')
            ->findOrFail($request->integer('data_type'));

        $term = $request->term();
        $filters = $request->filterValues($dataType);

        if ($term === null && $filters === []) {
            return redirect()
                ->route('search.index', ['data_type' => $dataType->id])
                ->withInput()
                ->withErrors(['q' => __('Enter a search value or choose at least one filter.')]);
        }

        $results = DataObjectSearch::query($dataType, $term, $filters)
            ->orderBy('display_name')
            ->orderBy('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (DataObject $dataObject): array => [
                'id' => $dataObject->id,
                'display_name' => $dataObject->display_name,
                'values' => $this->maskedValues($dataType, $dataObject),
            ]);

        $criteria = $dataType->properties
            ->filter(fn (DataTypeProperty $property): bool => isset($filters[$property->name]))
            ->map(fn (DataTypeProperty $property): array => [
                'label' => $property->display_name,
                'values' => array_map($property->filterLabel(...), $filters[$property->name]),
            ])
            ->values();

        return view('search.results', [
            'dataType' => $dataType,
            'term' => $term,
            'criteria' => $criteria,
            'results' => $results,
            'modifyUrl' => route('search.index', array_filter([
                'data_type' => $dataType->id,
                'q' => $term,
                'filters' => $filters,
            ])),
        ]);
    }

    /**
     * Only the masked values leave this method; the stored values are never
     * handed to the view.
     *
     * @return list<array{label: string, value: string|null}>
     */
    private function maskedValues(DataType $dataType, DataObject $dataObject): array
    {
        return $dataType->properties
            ->map(fn (DataTypeProperty $property): array => [
                'label' => $property->display_name,
                'value' => ValueMasker::mask(data_get($dataObject->data, $property->name), $property->storage_type),
            ])
            ->values()
            ->all();
    }
}
