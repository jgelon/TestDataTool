<?php

namespace App\Http\Controllers;

use App\Actions\Claims\ReleaseClaimsInBulk;
use App\Actions\Claims\ReleaseDataObjectClaim;
use App\Models\DataObjectClaim;
use App\Support\ValueMasker;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminClaimController extends Controller
{
    use AuthorizesRequests;

    /**
     * Every claim of every user. The objects stay masked: an administrator is not the claimer.
     */
    public function index(): View
    {
        $this->authorize('admin.claim.read');

        $claims = DataObjectClaim::query()
            ->with(['dataObject.dataType', 'user'])
            ->latest()
            ->latest('id')
            ->paginate(25)
            ->through(fn (DataObjectClaim $claim): array => [
                'claim' => $claim,
                'masked_name' => ValueMasker::mask($claim->dataObject->display_name) ?? '',
            ]);

        return view('admin.claims.index', [
            'claims' => $claims,
            'timezone' => config('app.timezone'),
        ]);
    }

    public function destroy(Request $request, DataObjectClaim $claim, ReleaseDataObjectClaim $release): RedirectResponse
    {
        $this->authorize('admin.claim.delete');

        $release->handle($claim, $request->user());

        return redirect()
            ->route('admin.claims.index')
            ->with('status', __('The object was unclaimed.'));
    }

    /**
     * Removes all claims, or the ones made before a given moment.
     */
    public function destroyMany(Request $request, ReleaseClaimsInBulk $releaseInBulk): RedirectResponse
    {
        $this->authorize('admin.claim.delete');

        $validated = $request->validate([
            'scope' => ['required', Rule::in(['all', 'before'])],
            'before' => ['required_if:scope,before', 'nullable', 'date'],
        ]);

        // The moment is entered in the time zone of the application, like the times that are shown.
        $before = $validated['scope'] === 'before'
            ? Carbon::parse($validated['before'], config('app.timezone'))
            : null;

        $count = $releaseInBulk->handle($request->user(), $before);

        return redirect()
            ->route('admin.claims.index')
            ->with('status', trans_choice('{0} There were no claims to remove.|{1} :count claim was removed.|[2,*] :count claims were removed.', $count));
    }
}
