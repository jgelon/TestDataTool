<?php

namespace App\Http\Controllers;

use App\Actions\Search\SearchDataObjects;
use App\Http\Requests\SearchRequest;
use App\Models\DataObject;
use App\Models\DataType;
use App\Models\DataTypeProperty;
use App\Support\DataObjectSearch;
use App\Support\MaskedDataObject;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SearchController extends Controller
{
    private const PER_PAGE = 15;

    private const MAX_SUGGESTIONS = 10;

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
        $ranges = old('ranges', $request->query('ranges', []));
        $ranges = is_array($ranges) ? $ranges : [];

        return view('search.index', [
            'dataTypes' => $dataTypes,
            'selectedDataType' => $selectedDataType,
            'filterProperties' => $selectedDataType?->properties->filter->isFilterable()->values() ?? collect(),
            'term' => is_string($term) ? $term : '',
            'filters' => $filters,
            'ranges' => $ranges,
            'includeClaimed' => (bool) old('include_claimed', $request->query('include_claimed', false)),
        ]);
    }

    /**
     * Autocomplete: stored values of one free-text property that start with
     * what has been typed. Limited to a few values per call.
     */
    public function suggestions(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'data_type' => ['required', 'integer', Rule::exists('data_types', 'id')],
            'property' => ['required', 'string', 'max:255'],
            'q' => ['nullable', 'string', 'max:255'],
        ]);

        $dataType = DataType::query()->with('properties')->findOrFail($validated['data_type']);
        $property = $dataType->properties->firstWhere('name', $validated['property']);

        abort_if($property === null || ! $property->suggestsStoredValues(), 404);

        return response()->json([
            'suggestions' => DataObjectSearch::suggestions(
                $dataType,
                $property,
                trim((string) ($validated['q'] ?? '')),
                self::MAX_SUGGESTIONS,
            ),
        ]);
    }

    /**
     * The results: read-only, filters are changed in the search window.
     */
    public function results(SearchRequest $request, SearchDataObjects $searchDataObjects): View|RedirectResponse
    {
        $dataType = DataType::query()
            ->with('properties')
            ->findOrFail($request->integer('data_type'));

        $term = $request->term();
        $filters = $request->filterValues($dataType);
        $ranges = $request->rangeValues($dataType);

        $results = $searchDataObjects->handle($dataType, $term, $filters, self::PER_PAGE, $ranges, $request->includeClaimed())->withQueryString();

        $criteria = $dataType->properties
            ->filter(fn (DataTypeProperty $property): bool => isset($filters[$property->name]))
            ->map(fn (DataTypeProperty $property): array => [
                'label' => $property->display_name,
                'values' => array_map($property->filterLabel(...), $filters[$property->name]),
            ])
            ->values();

        $criteria = $criteria->concat(
            $dataType->properties
                ->filter(fn (DataTypeProperty $property): bool => isset($ranges[$property->name]))
                ->map(fn (DataTypeProperty $property): array => [
                    'label' => $property->display_name,
                    'values' => [$this->rangeLabel($ranges[$property->name])],
                ]),
        )->values();

        $includeClaimed = $request->includeClaimed();

        return view('search.results', [
            'includeClaimed' => $includeClaimed,
            'dataType' => $dataType,
            'term' => $term,
            'criteria' => $criteria,
            'filterProperties' => $dataType->properties->filter->isFilterable()->values(),
            'filters' => $filters,
            'ranges' => $ranges,
            'results' => $results,
            'modifyUrl' => route('search.index', array_filter([
                'data_type' => $dataType->id,
                'q' => $term,
                'filters' => $filters,
                'ranges' => $ranges,
                'include_claimed' => $includeClaimed ? 1 : null,
            ])),
        ]);
    }

    /**
     * The details of one object, masked exactly as in the search results unless the
     * signed-in user holds its claim, with what is known about the claim and the
     * actions that belong to it.
     */
    public function show(Request $request, DataObject $dataObject): View
    {
        $dataObject->load(['dataType.properties', 'claim.user']);

        // Whoever holds the claim keeps access to the object, also without the search permission.
        abort_unless(
            $request->user()->can('dataobject.search') || $dataObject->claim?->user_id === $request->user()->id,
            403,
        );

        // Only the person who holds the claim gets to see the values; everybody else sees them masked.
        $revealed = $dataObject->claim?->user_id === $request->user()->id;

        return view('search.show', [
            'dataType' => $dataObject->dataType,
            'revealed' => $revealed,
            'object' => $revealed
                ? MaskedDataObject::reveal($dataObject, $dataObject->dataType)
                : MaskedDataObject::present($dataObject, $dataObject->dataType),
            'claim' => $dataObject->claim,
            'dataObject' => $dataObject,
        ]);
    }

    /**
     * @param  array{from: string|null, to: string|null}  $range
     */
    private function rangeLabel(array $range): string
    {
        return match (true) {
            $range['from'] !== null && $range['to'] !== null => $range['from'].' – '.$range['to'],
            $range['from'] !== null => __('From').' '.$range['from'],
            default => __('Until').' '.$range['to'],
        };
    }
}
