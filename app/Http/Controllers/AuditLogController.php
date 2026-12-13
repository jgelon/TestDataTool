<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    use AuthorizesRequests;

    private const PER_PAGE = 25;

    /**
     * The audit trail, newest first, optionally narrowed down.
     */
    public function index(Request $request): View
    {
        $this->authorize('audit.read');

        $filters = $request->validate([
            'group' => ['nullable', Rule::in(array_keys(AuditLog::GROUPS))],
            'user' => ['nullable', 'integer', 'min:1'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $entries = AuditLog::query()
            ->when($filters['group'] ?? null, fn ($query, string $group) => $query->inGroup($group))
            ->when($filters['user'] ?? null, fn ($query, $user) => $query->involving((int) $user))
            ->when($filters['from'] ?? null, fn ($query, string $from) => $query->where('created_at', '>=', Carbon::parse($from)->startOfDay()))
            ->when($filters['to'] ?? null, fn ($query, string $to) => $query->where('created_at', '<=', Carbon::parse($to)->endOfDay()))
            ->latest('created_at')
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('admin.audit.index', [
            'entries' => $entries,
            'filters' => $filters,
            'filteredUser' => isset($filters['user']) ? User::find($filters['user']) : null,
            'groups' => AuditLog::GROUPS,
        ]);
    }
}
