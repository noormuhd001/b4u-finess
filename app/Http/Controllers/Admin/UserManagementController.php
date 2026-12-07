<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MembershipPlan;
use App\Models\MembershipSwitchRequest;
use App\Models\ProgressLog;
use App\Models\Trainer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Barryvdh\DomPDF\Facade\Pdf;

class UserManagementController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->string('search')->trim()->toString();
        $users = User::query()
            ->whereKeyNot(Auth::id())
            ->when((int) Auth::user()->role === 3, fn ($query) => $query->where('role', 0))
            ->with('membershipPlan')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $scope = (int) Auth::user()->role === 3 ? fn ($query) => $query->where('role', 0) : fn ($query) => $query;
        $counts = [
            'all' => $scope(User::query())->count(),
            'active' => $scope(User::where('status', true))->count(),
            'admins' => (int) Auth::user()->role === 3 ? 0 : User::where('role', 1)->count(),
        ];
        $membershipPlans = MembershipPlan::orderBy('name')->get();

        return view('admin.user-management.index', compact('users', 'counts', 'search', 'membershipPlans'));
    }

    public function show(Request $request, User $user)
    {
        if ((int) Auth::user()->role === 3) {
            abort_unless((int) $user->role === 0, 404);
            $user->load('membershipPlan');
            $lastAttendance = $user->attendanceRecords()->latest('checked_in_at')->first();

            return view('admin.user-management.front-desk-show', compact('user', 'lastAttendance'));
        }

        $user->load(['membershipPlan', 'trainer']);
        $canAssignTrainer = $user->canBeAssignedTrainer();
        $trainers = $canAssignTrainer ? Trainer::orderBy('name')->get() : collect();
        $lastAttendance = $user->attendanceRecords()->latest('checked_in_at')->first();
        $checkedInToday = $user->attendanceRecords()->whereDate('check_in_date', today())->exists();
        $attendanceCount = $user->attendanceRecords()->count();
        $attendanceFilters = $request->validate([
            'attendance_from' => ['nullable', 'date'],
            'attendance_to' => ['nullable', 'date', 'after_or_equal:attendance_from'],
        ]);
        $attendance = $user->attendanceRecords()
            ->when(! empty($attendanceFilters['attendance_from']), fn ($query) => $query->whereDate('checked_in_at', '>=', $attendanceFilters['attendance_from']))
            ->when(! empty($attendanceFilters['attendance_to']), fn ($query) => $query->whereDate('checked_in_at', '<=', $attendanceFilters['attendance_to']))
            ->latest('checked_in_at')->paginate(10, ['*'], 'attendance_page')->withQueryString();
        $switchRequests = $user->membershipSwitchRequests()->with(['requestedPlan', 'reviewer'])->latest()->get();
        $membershipHistory = $user->membershipHistory()->latest('purchased_at')->latest('id')->get();
        $progress = $user->progress()
            ->with('logs.workout')
            ->latest('workout_on')
            ->paginate(10);

        return view('admin.user-management.show', compact('user', 'progress', 'lastAttendance', 'checkedInToday', 'attendanceCount', 'attendance', 'attendanceFilters', 'canAssignTrainer', 'trainers', 'switchRequests', 'membershipHistory'));
    }

    public function exportAttendancePdf(Request $request, User $user)
    {
        abort_unless((int) $user->role === 0, 404);
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $records = $user->attendanceRecords()
            ->when(! empty($filters['from']), fn ($query) => $query->whereDate('checked_in_at', '>=', $filters['from']))
            ->when(! empty($filters['to']), fn ($query) => $query->whereDate('checked_in_at', '<=', $filters['to']))
            ->orderBy('checked_in_at')->get();

        return Pdf::loadView('admin.reports.member-attendance-pdf', [
            'user' => $user,
            'records' => $records,
            'from' => $filters['from'] ?? null,
            'to' => $filters['to'] ?? null,
        ])->download('attendance-'.$user->id.'.pdf');
    }

    public function frontDeskCheckIn(User $user)
    {
        abort_unless(in_array((int) Auth::user()->role, [1, 3], true) && (int) $user->role === 0, 403);
        $result = DB::transaction(function () use ($user) {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);
            if (! $lockedUser->hasActiveMembership()) return 'inactive';
            if ($lockedUser->attendanceRecords()->whereDate('check_in_date', today())->exists()) return 'already';
            $lockedUser->attendanceRecords()->create(['check_in_date' => today(), 'checked_in_at' => now()]);
            return 'checked';
        });
        return back()->with($result === 'checked' ? 'success' : 'error', match ($result) {
            'checked' => 'Member checked in successfully.',
            'already' => 'This member is already checked in today.',
            default => 'Check-in requires an active paid membership.',
        });
    }

    public function assignTrainer(Request $request, User $user)
    {
        $validated = $request->validate([
            'trainer_id' => ['nullable', 'integer', Rule::exists('trainers', 'id')],
        ]);

        $trainerId = $validated['trainer_id'] ?? null;

        if ($trainerId !== null && ! $user->canBeAssignedTrainer()) {
            return back()->withErrors([
                'trainer_id' => 'A trainer can only be assigned to a member with an active, non-Basic subscription.',
            ]);
        }

        $user->update(['trainer_id' => $trainerId]);

        return redirect()->route('admin.user-management.show', $user)
            ->with('success', $trainerId !== null ? 'Trainer assigned successfully.' : 'Trainer assignment removed.');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9\s().-]{7,30}$/'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in(array_keys(config('constant.role')))],
            'membership_plan_id' => ['nullable', 'integer', Rule::exists('membership_plans', 'id')],
        ]);

        User::create($validated + ['status' => true]);

        return redirect()->route('admin.user-management.index')->with('success', 'User created successfully.');
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9\s().-]{7,30}$/'],
            'role' => ['required', Rule::in(array_keys(config('constant.role')))],
            'membership_plan_id' => ['nullable', 'integer', Rule::exists('membership_plans', 'id')],
            'membership_duration_months' => ['nullable', 'integer', Rule::in([1, 3, 6, 12])],
            'cash_payment_status' => ['required', Rule::in(['pending', 'received'])],
        ]);

        if ($validated['cash_payment_status'] === 'received' && ! $validated['membership_plan_id']) {
            return back()->withErrors([
                'membership_plan_id' => 'Assign a membership plan before marking payment as received.',
            ])->withInput();
        }

        if ($user->is(Auth::user()) && (int) $validated['role'] !== 1) {
            return back()->with('error', 'You cannot change your own administrator role.');
        }

        $planChanged = (int) $user->membership_plan_id !== (int) ($validated['membership_plan_id'] ?? 0);
        $durationMonths = (int) ($validated['membership_duration_months'] ?? $user->membership_duration_months ?? 1);
        $durationChanged = $durationMonths !== (int) ($user->membership_duration_months ?? 1);
        $wasPaid = $user->cash_payment_status === 'received';
        $validated['membership_duration_months'] = $durationMonths;
        $user->update($validated);
        if ($planChanged || $durationChanged) {
            $this->refreshMembershipPrice($user);
        }
        $this->syncMembershipDates($user, $wasPaid, $planChanged || $durationChanged);

        if ($planChanged && $user->cash_payment_status === 'received') {
            $user->membershipSwitchRequests()
                ->where('status', 'approved')
                ->where('requested_plan_id', $user->membership_plan_id)
                ->latest()
                ->first()
                ?->update(['status' => 'completed']);
        }

        return redirect()->route('admin.user-management.index')->with('success', 'User details updated successfully.');
    }

    public function updatePaymentStatus(Request $request, User $user)
    {
        $validated = $request->validate([
            'cash_payment_status' => ['required', Rule::in(['pending', 'received'])],
        ]);

        if ((int) $user->role !== 0) {
            return back()->with('error', 'Cash membership payments can only be recorded for member accounts.');
        }

        if ($validated['cash_payment_status'] === 'received' && ! $user->membership_plan_id) {
            return back()->with('error', 'Assign a membership plan before marking payment as received.');
        }

        $wasPaid = $user->cash_payment_status === 'received';
        $user->update($validated);
        $this->syncMembershipDates($user, $wasPaid, false);

        return redirect()->route('admin.user-management.index')->with(
            'success',
            $user->cash_payment_status === 'received' ? 'Cash payment marked as received.' : 'Cash payment marked as pending.'
        );
    }

    public function renewMembership(Request $request, User $user)
    {
        if ((int) $user->role !== 0) {
            return back()->with('error', 'Only member accounts can be renewed.');
        }

        $user->load('membershipPlan');
        if (! $user->membershipPlan) {
            return back()->with('error', 'Assign a membership plan before recording a renewal.');
        }

        $validated = $request->validate([
            'duration_months' => ['required', 'integer', Rule::in([1, 3, 6, 12])],
        ]);
        $durationMonths = (int) $validated['duration_months'];
        $renewalStartsAt = $user->membership_expires_at?->isFuture()
            ? $user->membership_expires_at->copy()
            : now();

        if (! $user->membership_started_at) {
            $user->membership_started_at = $renewalStartsAt;
        }
        $user->membership_duration_months = $durationMonths;
        $user->membership_expires_at = $renewalStartsAt->copy()->addMonthsNoOverflow($durationMonths);
        $user->membership_original_price = number_format((float) $user->membershipPlan->price * $durationMonths, 2, '.', '');
        $user->membership_discount_amount = '0.00';
        $user->membership_final_price = $user->membership_original_price;
        $user->membership_offer_id = null;
        $user->cash_payment_status = 'received';
        $user->save();
        $this->recordMembershipHistory($user, 'renewal', $renewalStartsAt);

        return redirect()->route('admin.user-management.show', $user)
            ->with('success', 'Cash payment recorded and membership renewed.');
    }

    public function reviewMembershipSwitch(Request $request, User $user, MembershipSwitchRequest $switchRequest)
    {
        abort_unless((int) $user->role === 0 && (int) $switchRequest->user_id === (int) $user->id, 404);

        if ($switchRequest->status !== 'pending') {
            return back()->with('error', 'This membership payment request has already been reviewed.');
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected'])],
        ]);

        if ($validated['status'] === 'approved') {
            $result = DB::transaction(function () use ($user, $switchRequest) {
                $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);
                $lockedRequest = MembershipSwitchRequest::query()->lockForUpdate()->findOrFail($switchRequest->id);

                if ($lockedRequest->status !== 'pending') {
                    return 'already_reviewed';
                }

                $membershipIsActive = $lockedUser->hasActiveMembership();
                if ($membershipIsActive && $lockedRequest->request_type !== 'renewal') {
                    return 'membership_active';
                }

                $plan = MembershipPlan::find($lockedRequest->requested_plan_id);
                if (! $plan || (! $plan->is_active && $lockedRequest->request_type !== 'renewal')) {
                    return 'plan_unavailable';
                }

                $startsAt = $membershipIsActive && $lockedUser->membership_expires_at?->isFuture()
                    ? $lockedUser->membership_expires_at->copy()
                    : now();
                $durationMonths = (int) $lockedRequest->duration_months;
                $subtotal = (string) $lockedRequest->quoted_amount;

                $lockedUser->membership_plan_id = $plan->id;
                $lockedUser->membership_duration_months = $durationMonths;
                if (! $membershipIsActive || ! $lockedUser->membership_started_at) {
                    $lockedUser->membership_started_at = $startsAt;
                }
                $lockedUser->membership_expires_at = $startsAt->copy()->addMonthsNoOverflow($durationMonths);
                $lockedUser->membership_original_price = $subtotal;
                $lockedUser->membership_discount_amount = '0.00';
                $lockedUser->membership_final_price = $subtotal;
                $lockedUser->membership_offer_id = null;
                $lockedUser->cash_payment_status = 'received';
                $lockedUser->save();

                $this->recordMembershipHistory(
                    $lockedUser,
                    $lockedRequest->request_type === 'renewal' ? 'renewal' : 'switch',
                    $startsAt,
                );

                $lockedRequest->update([
                    'status' => 'approved',
                    'reviewed_by' => Auth::id(),
                    'reviewed_at' => now(),
                ]);

                return 'approved';
            });

            if ($result !== 'approved') {
                $message = match ($result) {
                    'membership_active' => 'This member currently has an active membership. The request can be approved after it expires.',
                    'plan_unavailable' => 'The requested membership plan is no longer available.',
                    default => 'This membership request has already been reviewed.',
                };

                return back()->with('error', $message);
            }
        } else {
            $switchRequest->update([
                'status' => 'rejected',
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);
        }

        return redirect()->route('admin.user-management.show', $user)
            ->with('success', $validated['status'] === 'approved'
                ? 'Cash payment confirmed and membership activated.'
                : 'Membership request declined.');
    }

    public function updateStatus(Request $request, User $user)
    {
        $validated = $request->validate([
            'status' => ['required', 'boolean'],
        ]);

        if ($user->is(Auth::user()) && ! $validated['status']) {
            return back()->with('error', 'You cannot deactivate your own administrator account.');
        }

        $user->update(['status' => $validated['status']]);

        return redirect()->route('admin.user-management.index')->with(
            'success',
            $user->status ? 'User account activated.' : 'User account deactivated.'
        );
    }

    public function destroy(User $user)
    {
        if ($user->is(Auth::user())) {
            return redirect()->route('admin.user-management.index')
                ->with('error', 'You cannot delete your own administrator account.');
        }

        if ($user->membershipHistory()->exists()) {
            return redirect()->route('admin.user-management.show', $user)
                ->with('error', 'This account has payment history and cannot be deleted. Pause the account to preserve its records.');
        }

        $image = $user->image;

        DB::transaction(function () use ($user) {
            $progressIds = $user->progress()->pluck('id');

            ProgressLog::query()
                ->where('user_id', $user->id)
                ->orWhereIn('progress_id', $progressIds)
                ->delete();

            $user->progress()->delete();
            $user->badges()->detach();
            $user->delete();
        });

        if ($image) {
            Storage::disk('public')->delete($image);
        }

        return redirect()->route('admin.user-management.index')
            ->with('success', 'User account and associated data deleted successfully.');
    }

    private function syncMembershipDates(User $user, bool $wasPaid, bool $membershipChanged): void
    {
        if ($user->cash_payment_status !== 'received') {
            return;
        }

        $user->load('membershipPlan');
        if (! $user->membershipPlan) {
            return;
        }

        if ($user->membership_original_price === null) {
            $this->refreshMembershipPrice($user);
        }

        if (! $wasPaid || ! $user->membership_started_at) {
            $user->membership_started_at = now();
        }

        if (! $wasPaid || ! $user->membership_expires_at || $membershipChanged) {
            $user->membership_expires_at = $user->membership_started_at
                ->copy()
                ->addMonthsNoOverflow($user->membership_duration_months ?: $user->membershipPlan->duration_months);
        }

        $user->save();

        if (! $wasPaid || $membershipChanged) {
            $this->recordMembershipHistory($user, $wasPaid ? 'renewal' : 'purchase', $user->membership_started_at);
        }
    }

    private function recordMembershipHistory(User $user, string $eventType, $startsAt): void
    {
        $user->load(['membershipPlan', 'membershipOffer']);

        if (! $user->membershipPlan || ! $user->membership_expires_at) {
            return;
        }

        $user->membershipHistory()->create([
            'membership_plan_id' => $user->membership_plan_id,
            'plan_name' => $user->membershipPlan->name,
            'event_type' => $eventType,
            'purchased_at' => now(),
            'starts_at' => $startsAt,
            'expires_at' => $user->membership_expires_at,
            'duration_months' => $user->membership_duration_months ?: $user->membershipPlan->duration_months,
            'original_price' => $user->membership_original_price,
            'discount_amount' => $user->membership_discount_amount,
            'final_price' => $user->membership_final_price,
            'offer_title' => $user->membershipOffer?->title,
        ]);
    }

    private function refreshMembershipPrice(User $user): void
    {
        $user->load('membershipPlan');
        if (! $user->membershipPlan) {
            $user->membership_original_price = null;
            $user->membership_discount_amount = null;
            $user->membership_final_price = null;
            $user->membership_offer_id = null;
            return;
        }

        $durationMonths = $user->membership_duration_months ?: 1;
        $subtotal = number_format((float) $user->membershipPlan->price * $durationMonths, 2, '.', '');
        $user->membership_original_price = $subtotal;
        $user->membership_discount_amount = '0.00';
        $user->membership_final_price = $subtotal;
        $user->membership_offer_id = null;
        $user->save();
    }
}
