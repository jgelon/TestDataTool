<?php

namespace App\Http\Controllers;

use App\Actions\Claims\ClaimDataObject;
use App\Actions\Claims\ObjectAlreadyClaimed;
use App\Actions\Claims\ReleaseDataObjectClaim;
use App\Actions\Claims\RequestClaimRelease;
use App\Models\DataObject;
use App\Models\DataObjectClaim;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DataObjectClaimController extends Controller
{
    use AuthorizesRequests;

    public function store(Request $request, DataObject $dataObject, ClaimDataObject $claimDataObject): RedirectResponse
    {
        $validated = $request->validate([
            'test_ids' => ['nullable', 'string', 'max:255'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $claimDataObject->handle($dataObject, $request->user(), $validated['test_ids'] ?? null, $validated['reason'] ?? null);
        } catch (ObjectAlreadyClaimed) {
            return redirect()
                ->route('search.show', $dataObject)
                ->with('error', __('This object was claimed by somebody else a moment ago.'));
        }

        return redirect()
            ->route('search.show', $dataObject)
            ->with('status', __('You claimed this object. It no longer shows up in search results.'));
    }

    public function destroy(Request $request, DataObjectClaim $claim, ReleaseDataObjectClaim $release): RedirectResponse
    {
        $this->authorize('release', $claim);

        $dataObject = $claim->dataObject;
        $release->handle($claim, $request->user());

        return redirect()
            ->route('search.show', $dataObject)
            ->with('status', __('The object was unclaimed.'));
    }

    /**
     * Sends the person who holds the claim an email asking them to release it.
     */
    public function requestRelease(Request $request, DataObject $dataObject, RequestClaimRelease $requestClaimRelease): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'message' => ['nullable', 'string', 'max:500'],
        ]);

        $claim = $dataObject->claim;

        abort_if($claim === null || $claim->user_id === $request->user()->id, 404);

        if (($availableAt = $claim->releaseRequestAvailableAt()) !== null) {
            $error = __('A request was already sent :time ago. Another one can be sent in :wait.', [
                'time' => $claim->release_requested_at->diffForHumans(syntax: CarbonInterface::DIFF_ABSOLUTE),
                'wait' => $availableAt->diffForHumans(syntax: CarbonInterface::DIFF_ABSOLUTE),
            ]);

            return $request->expectsJson()
                ? response()->json(['errors' => ['message' => [$error]]], 422)
                : redirect()->route('search.show', $dataObject)->withErrors(['message' => $error]);
        }

        $requestClaimRelease->handle($claim, $request->user(), $validated['message'] ?? null);

        if ($request->expectsJson()) {
            return response()->json(null, 204);
        }

        return redirect()
            ->route('search.show', $dataObject)
            ->with('status', RequestClaimRelease::sendsMail()
                ? __('An email was sent to :name, asking to unclaim this object.', ['name' => $claim->user->name])
                : __('The request is recorded. This server cannot send email, so send it yourself to :email.', ['email' => $claim->user->email]));
    }
}
