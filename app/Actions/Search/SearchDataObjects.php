<?php

namespace App\Actions\Search;

use App\Models\DataObject;
use App\Models\DataType;
use App\Support\DataObjectSearch;
use App\Support\MaskedDataObject;
use Illuminate\Pagination\LengthAwarePaginator;

class SearchDataObjects
{
    /**
     * Searches the objects of a data type and returns a page of results.
     *
     * Every channel that lists search results (web, API) goes through here, so
     * values are masked in one place: the stored values never leave this class.
     *
     * @param  array<string, list<string>>  $filters  selected values keyed by property name
     * @param  array<string, array{from: string|null, to: string|null}>  $ranges  date ranges keyed by property name
     * @param  bool  $includeClaimed  claimed objects are left out unless this is set
     * @return LengthAwarePaginator<int, array{id: int, display_name: string, claimed: bool, claimed_by: string|null, values: list<array{name: string, label: string, value: string|null}>}>
     */
    public function handle(DataType $dataType, ?string $term, array $filters, int $perPage = 15, array $ranges = [], bool $includeClaimed = false): LengthAwarePaginator
    {
        $dataType->loadMissing('properties');

        $query = DataObjectSearch::query($dataType, $term, $filters, $ranges);

        if ($includeClaimed) {
            $query->with('claim.user');
        } else {
            $query->whereDoesntHave('claim');
        }

        // Every property is on the details page; the results list only the ones marked to show there.
        $shown = $dataType->properties->where('show_in_results', true)->pluck('name')->all();

        return $query
            ->orderBy('display_name')
            ->orderBy('id')
            ->paginate($perPage)
            ->through(fn (DataObject $dataObject): array => [
                ...$this->onlyShown(MaskedDataObject::present($dataObject, $dataType), $shown),
                'claimed' => $includeClaimed && $dataObject->claim !== null,
                'claimed_by' => $includeClaimed ? $dataObject->claim?->user?->name : null,
            ]);
    }

    /**
     * @param  array{id: int, display_name: string, values: list<array{name: string, label: string, value: string|null}>}  $presented
     * @param  list<string>  $shown
     * @return array{id: int, display_name: string, values: list<array{name: string, label: string, value: string|null}>}
     */
    private function onlyShown(array $presented, array $shown): array
    {
        $presented['values'] = array_values(array_filter(
            $presented['values'],
            static fn (array $value): bool => in_array($value['name'], $shown, true),
        ));

        return $presented;
    }
}
