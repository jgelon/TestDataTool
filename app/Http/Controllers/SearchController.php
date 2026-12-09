<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchRequest;
use App\Models\DataObject;
use App\Models\DataType;
use App\Models\DataTypeProperty;
use App\Support\DataObjectSearch;
use App\Support\ValueMasker;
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
    public function results(SearchRequest $request): View|RedirectResponse
    {
        $dataType = DataType::query()
            ->with('properties')
            ->findOrFail($request->integer('data_type'));

        $term = $request->term();
        $filters = $request->filterValues($dataType);
        $ranges = $request->rangeValues($dataType);

        if ($term === null && $filters === [] && $ranges === []) {
            return redirect()
                ->route('search.index', ['data_type' => $dataType->id])
                ->withInput()
                ->withErrors(['q' => __('Enter a search value or choose at least one filter.')]);
        }

        $results = DataObjectSearch::query($dataType, $term, $filters, $ranges)
            ->orderBy('display_name')
            ->orderBy('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (DataObject $dataObject): array => [
                'id' => $dataObject->id,
                // The object itself is always masked; its properties only when they are marked as masked.
                'display_name' => ValueMasker::mask($dataObject->display_name) ?? '',
                'values' => $this->maskedValues($dataType, $dataObject),
            ]);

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

        return view('search.results', [
            'dataType' => $dataType,
            'term' => $term,
            'criteria' => $criteria,
            'results' => $results,
            'modifyUrl' => route('search.index', array_filter([
                'data_type' => $dataType->id,
                'q' => $term,
                'filters' => $filters,
                'ranges' => $ranges,
            ])),
        ]);
    }

    private function plainValue(mixed $value): ?string
    {
        return match (true) {
            $value === null => null,
            is_bool($value) => $value ? __('Yes') : __('No'),
            is_array($value) => implode(', ', array_map('strval', array_filter($value, 'is_scalar'))),
            default => trim((string) $value) === '' ? null : trim((string) $value),
        };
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

    /**
     * Properties marked as masked leave this method masked, so their stored
     * values are never handed to the view. Other properties are shown as stored.
     *
     * @return list<array{label: string, value: string|null}>
     */
    private function maskedValues(DataType $dataType, DataObject $dataObject): array
    {
        return $dataType->properties
            ->map(fn (DataTypeProperty $property): array => [
                'label' => $property->display_name,
                'value' => $property->masked
                    ? ValueMasker::mask(data_get($dataObject->data, $property->name), $property->storage_type)
                    : $this->plainValue(data_get($dataObject->data, $property->name)),
            ])
            ->values()
            ->all();
    }
}
