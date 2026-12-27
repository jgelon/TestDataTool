<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Claims\ClaimDataObject;
use App\Actions\Claims\ClaimNextDataObject;
use App\Actions\Claims\ObjectAlreadyClaimed;
use App\Actions\Claims\ReleaseDataObjectClaim;
use App\Http\Controllers\Controller;
use App\Http\Requests\ClaimNextRequest;
use App\Http\Resources\DataObjectResource;
use App\Models\DataObject;
use App\Models\DataType;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Claiming from automated tests. The response of a claim holds the values of the object.
 */
class ClaimController extends Controller
{
    use AuthorizesRequests;

    /**
     * Claims one object. Answers 409 when it is claimed already.
     */
    public function store(Request $request, DataObject $dataObject, ClaimDataObject $claimDataObject): JsonResponse
    {
        $validated = $request->validate([
            'test_ids' => ['nullable', 'string', 'max:255'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $claimDataObject->handle($dataObject, $request->user(), $validated['test_ids'] ?? null, $validated['reason'] ?? null);
        } catch (ObjectAlreadyClaimed) {
            abort(409, __('This object is claimed already.'));
        }

        return $this->claimed($request, $dataObject->load('claim'));
    }

    /**
     * Claims the first free object of a data type that matches the search criteria.
     * Answers 404 when there is none.
     */
    public function next(ClaimNextRequest $request, ClaimNextDataObject $claimNextDataObject): JsonResponse
    {
        $dataType = DataType::query()->with('properties')->findOrFail($request->integer('data_type'));

        try {
            $dataObject = $claimNextDataObject->handle(
                $dataType,
                $request->term(),
                $request->filterValues($dataType),
                $request->rangeValues($dataType),
                $request->user(),
                $request->validated('test_ids'),
                $request->validated('reason'),
            );
        } catch (ObjectAlreadyClaimed) {
            abort(409, __('The matching objects were claimed by others. Try again.'));
        }

        abort_if($dataObject === null, 404, __('No free object matches.'));

        return $this->claimed($request, $dataObject);
    }

    /**
     * Releases a claim: your own, or anybody's with admin.claim.delete.
     */
    public function destroy(Request $request, DataObject $dataObject, ReleaseDataObjectClaim $release): Response
    {
        $claim = $dataObject->claim;

        abort_if($claim === null, 404, __('This object is not claimed.'));

        $this->authorize('release', $claim);
        $release->handle($claim, $request->user());

        return response()->noContent();
    }

    private function claimed(Request $request, DataObject $dataObject): JsonResponse
    {
        return (new DataObjectResource($dataObject))->toResponse($request)->setStatusCode(201);
    }
}
