<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\SystemSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RenewalFollowUpController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['expiring', 'expired', 'inactive', 'all'])],
        ]);
        $status = $filters['status'] ?? 'expiring';
        $today = Carbon::today();
        $inactiveDays = (int) SystemSetting::getValue('inactive_member_days', '30');
        $membersQuery = User::query()
            ->with('membershipPlan')
            ->withMax('attendanceRecords', 'checked_in_at')
            ->where('role', 0)
            ->where('status', true)
            ->where('cash_payment_status', 'received')
            ->whereNotNull('membership_plan_id')
            ->whereNotNull('membership_expires_at');

        if ($status === 'expiring') {
            $membersQuery->whereDate('membership_expires_at', '>=', $today)
                ->whereDate('membership_expires_at', '<=', $today->copy()->addDays(30));
        } elseif ($status === 'expired') {
            $membersQuery->whereDate('membership_expires_at', '<', $today);
        } elseif ($status === 'inactive') {
            $membersQuery->where('membership_expires_at', '>', now())
                ->whereDoesntHave('attendanceRecords', fn ($query) => $query->where('checked_in_at', '>=', now()->subDays($inactiveDays)));
        } else {
            $membersQuery->whereDate('membership_expires_at', '<=', $today->copy()->addDays(30));
        }

        $members = $membersQuery->orderBy('membership_expires_at')->paginate(15)->withQueryString();
        $counts = [
            'expiring' => $this->baseMembers()->whereDate('membership_expires_at', '>=', $today)->whereDate('membership_expires_at', '<=', $today->copy()->addDays(30))->count(),
            'expired' => $this->baseMembers()->whereDate('membership_expires_at', '<', $today)->count(),
            'inactive' => $this->baseMembers()->where('membership_expires_at', '>', now())->whereDoesntHave('attendanceRecords', fn ($query) => $query->where('checked_in_at', '>=', now()->subDays($inactiveDays)))->count(),
        ];

        return view('admin.renewals.index', compact('members', 'status', 'counts', 'inactiveDays'));
    }

    public function updateInactiveDays(Request $request): RedirectResponse
    {
        $validated = $request->validate(['inactive_days' => ['required', 'integer', Rule::in([7, 14, 30])]]);
        SystemSetting::updateOrCreate(['key' => 'inactive_member_days'], ['value' => (string) $validated['inactive_days']]);

        return redirect()->route('admin.renewals.index', ['status' => 'inactive'])->with('success', 'Inactive member follow-up period updated.');
    }

    private function baseMembers()
    {
        return User::query()->where('role', 0)->where('status', true)
            ->where('cash_payment_status', 'received')->whereNotNull('membership_plan_id')->whereNotNull('membership_expires_at');
    }
}
