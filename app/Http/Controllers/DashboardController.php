<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\DataObject;
use App\Models\DataObjectClaim;
use App\Models\DataObjectImport;
use App\Models\DataType;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * The overview of the signed-in user: what exists, what they claimed, and, depending on
     * their permissions, what happened lately and what needs attention.
     */
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $objectCount = DataObject::query()->count();
        $claimedCount = DataObjectClaim::query()->count();
        $myClaimCount = $user->dataObjectClaims()->count();

        $dataTypes = DataType::query()
            ->withCount([
                'objects',
                'objects as claimed_objects_count' => fn ($query) => $query->whereHas('claim'),
            ])
            ->orderByDesc('objects_count')
            ->orderBy('display_name')
            ->get();

        $myClaims = $user->dataObjectClaims()
            ->with('dataObject.dataType')
            ->latest()
            ->latest('id')
            ->limit(5)
            ->get();

        $myImports = $user->can('dataobject.create')
            ? DataObjectImport::query()
                ->with('dataType')
                ->where('user_id', $user->getKey())
                ->latest()
                ->latest('id')
                ->limit(3)
                ->get()
            : collect();

        $latestClaims = $user->can('admin.claim.read')
            ? DataObjectClaim::query()
                ->with(['user', 'dataObject.dataType'])
                ->latest()
                ->latest('id')
                ->limit(5)
                ->get()
            : collect();

        $activity = $user->can('audit.read')
            ? AuditLog::query()->latest()->latest('id')->limit(5)->get()
            : collect();

        return view('dashboard', [
            'dataTypeCount' => $dataTypes->count(),
            'objectCount' => $objectCount,
            'availableCount' => max(0, $objectCount - $claimedCount),
            'claimedCount' => $claimedCount,
            'myClaimCount' => $myClaimCount,
            'dataTypes' => $dataTypes->take(6),
            'myClaims' => $myClaims,
            'myImports' => $myImports,
            'latestClaims' => $latestClaims,
            'activity' => $activity,
            'attentionCount' => $user->can('admin.import.read') ? DataObjectImport::query()->needingAttention()->count() : 0,
        ]);
    }
}
