<?php

namespace App\Http\Controllers;

use App\Actions\Claims\ClaimDataObjects;
use App\Actions\DataObjects\DeleteDataObjects;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Actions on the objects ticked in the list of a data type. At most 100 at a time.
 */
class DataObjectBulkController extends Controller
{
    use AuthorizesRequests;

    private const MAX_OBJECTS = 100;

    public function destroy(Request $request, DeleteDataObjects $deleteDataObjects): RedirectResponse
    {
        $this->authorize('dataobject.bulk_delete');

        $ids = $this->selectedIds($request);
        $result = $deleteDataObjects->handle($ids);

        $message = trans_choice('{0} No objects were deleted.|{1} :count object was deleted.|[2,*] :count objects were deleted.', $result['deleted']);

        if ($result['skipped'] > 0) {
            $message .= ' '.trans_choice('{1} :count object was kept because it is claimed. Unclaim it first.|[2,*] :count objects were kept because they are claimed. Unclaim them first.', $result['skipped']);
        }

        return back()->with($result['deleted'] > 0 ? 'status' : 'error', $message);
    }

    public function claim(Request $request, ClaimDataObjects $claimDataObjects): RedirectResponse
    {
        $this->authorize('dataobject.bulk_claim');
        $this->authorize('dataobject.claim');

        $ids = $this->selectedIds($request);
        $validated = $request->validate([
            'test_ids' => ['nullable', 'string', 'max:255'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $result = $claimDataObjects->handle($ids, $request->user(), $validated['test_ids'] ?? null, $validated['reason'] ?? null);

        $message = trans_choice('{0} No objects were claimed.|{1} You claimed :count object.|[2,*] You claimed :count objects.', $result['claimed']);

        if ($result['skipped'] > 0) {
            $message .= ' '.trans_choice('{1} :count object was skipped because somebody else claimed it.|[2,*] :count objects were skipped because somebody else claimed them.', $result['skipped']);
        }

        return back()->with($result['claimed'] > 0 ? 'status' : 'error', $message);
    }

    /**
     * @return list<int>
     */
    private function selectedIds(Request $request): array
    {
        $validated = $request->validate([
            'objects' => ['required', 'array', 'min:1', 'max:'.self::MAX_OBJECTS],
            'objects.*' => ['integer'],
        ]);

        return array_values(array_unique(array_map('intval', $validated['objects'])));
    }
}
