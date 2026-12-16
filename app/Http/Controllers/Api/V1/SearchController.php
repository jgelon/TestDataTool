<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Search\SearchDataObjects;
use App\Http\Controllers\Controller;
use App\Http\Requests\SearchRequest;
use App\Http\Resources\SearchResultResource;
use App\Models\DataType;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

class SearchController extends Controller
{
    private const PER_PAGE = 15;

    /**
     * Searches the objects of one data type. The object name and the
     * properties marked as masked are partially obfuscated, exactly as on the web.
     * Claimed objects are left out unless include_claimed is set.
     */
    public function __invoke(SearchRequest $request, SearchDataObjects $searchDataObjects): AnonymousResourceCollection
    {
        $dataType = DataType::query()
            ->with('properties')
            ->findOrFail($request->integer('data_type'));

        $term = $request->term();
        $filters = $request->filterValues($dataType);
        $ranges = $request->rangeValues($dataType);

        if ($term === null && $filters === [] && $ranges === []) {
            throw ValidationException::withMessages([
                'q' => [__('Enter a search value or choose at least one filter.')],
            ]);
        }

        return SearchResultResource::collection(
            $searchDataObjects->handle($dataType, $term, $filters, self::PER_PAGE, $ranges, $request->includeClaimed())->withQueryString()
        );
    }
}
