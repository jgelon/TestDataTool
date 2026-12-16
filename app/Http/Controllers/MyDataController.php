<?php

namespace App\Http\Controllers;

use App\Actions\Claims\ReleaseDataObjectClaim;
use App\Models\DataObjectClaim;
use App\Support\ValueMasker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MyDataController extends Controller
{
    /**
     * Everything the signed-in user has claimed. Names stay masked here as well.
     */
    public function index(Request $request): View
    {
        $claims = $request->user()->dataObjectClaims()
            ->with('dataObject.dataType')
            ->latest()
            ->latest('id')
            ->paginate(25)
            ->through(fn (DataObjectClaim $claim): array => [
                'claim' => $claim,
                'masked_name' => ValueMasker::mask($claim->dataObject->display_name) ?? '',
            ]);

        return view('my-data.index', ['claims' => $claims]);
    }

    /**
     * Releases the selected claims. Only claims of the signed-in user can be released here.
     */
    public function release(Request $request, ReleaseDataObjectClaim $release): RedirectResponse
    {
        $validated = $request->validate([
            'claims' => ['required', 'array', 'min:1'],
            'claims.*' => ['integer'],
        ], [
            'claims.required' => __('Select at least one object to unclaim.'),
            'claims.min' => __('Select at least one object to unclaim.'),
        ]);

        $claims = $request->user()->dataObjectClaims()->whereIn('id', $validated['claims'])->get();
        $claims->each(fn (DataObjectClaim $claim) => $release->handle($claim, $request->user()));

        return redirect()
            ->route('my-data.index')
            ->with('status', trans_choice('{1} :count object was unclaimed.|[0,*] :count objects were unclaimed.', $claims->count()));
    }

    public function releaseAll(Request $request, ReleaseDataObjectClaim $release): RedirectResponse
    {
        $claims = $request->user()->dataObjectClaims()->get();
        $claims->each(fn (DataObjectClaim $claim) => $release->handle($claim, $request->user()));

        return redirect()
            ->route('my-data.index')
            ->with('status', trans_choice('{1} :count object was unclaimed.|[0,*] :count objects were unclaimed.', $claims->count()));
    }
}
