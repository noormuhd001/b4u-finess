<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\MembershipPlan;

class MembershipController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        abort_unless((int) $user->role === 0, 403);

        $user->load(['membershipPlan', 'membershipOffer']);
        $history = $user->membershipHistory()->latest('purchased_at')->latest('id')->paginate(10);
        $plans = MembershipPlan::query()
            ->where('is_active', true)
            ->orderBy('price')
            ->get();
        if ($user->membershipPlan && ! $plans->contains('id', $user->membershipPlan->id)) {
            $plans->prepend($user->membershipPlan);
        }
        $switchRequests = $user->membershipSwitchRequests()->with('requestedPlan')->latest()->get();

        return view('membership.index', compact('user', 'history', 'plans', 'switchRequests'));
    }

    public function requestSwitch(Request $request)
    {
        $user = Auth::user();
        abort_unless((int) $user->role === 0, 403);

        if ($user->cash_payment_status !== 'received') {
            return back()->with('error', 'Your current membership payment is still awaiting approval.');
        }

        $validated = $request->validate([
            'membership_plan_id' => [
                'required',
                'integer',
                Rule::exists('membership_plans', 'id'),
            ],
            'duration_months' => ['required', 'integer', Rule::in([1, 3, 6, 12])],
        ]);

        $hasOpenRequest = $user->membershipSwitchRequests()
            ->where('status', 'pending')
            ->exists();
        if ($hasOpenRequest) {
            return back()->with('error', 'You already have a membership payment request awaiting approval.');
        }

        $plan = MembershipPlan::findOrFail($validated['membership_plan_id']);
        $durationMonths = (int) $validated['duration_months'];
        $requestType = (int) $plan->id === (int) $user->membership_plan_id ? 'renewal' : 'switch';

        if (! $plan->is_active && $requestType !== 'renewal') {
            return back()->withErrors(['membership_plan_id' => 'That plan is no longer available. Choose an active plan.'])->withInput();
        }

        if ($user->hasActiveMembership() && $requestType !== 'renewal') {
            return back()->with('error', 'You can switch to another plan after your current membership expires. You can renew your current plan now.');
        }

        $user->membershipSwitchRequests()->create([
            'current_plan_name' => $user->membershipPlan?->name,
            'requested_plan_id' => $plan->id,
            'requested_plan_name' => $plan->name,
            'request_type' => $requestType,
            'duration_months' => $durationMonths,
            'quoted_amount' => number_format((float) $plan->price * $durationMonths, 2, '.', ''),
            'status' => 'pending',
        ]);

        $message = $requestType === 'renewal' && $user->hasActiveMembership()
            ? 'Renewal request sent. After cash payment is confirmed, the renewal period will begin when your current membership expires.'
            : ucfirst($requestType).' request sent. Pay the quoted amount in cash to the gym owner; the plan activates after payment approval.';

        return redirect()->route('membership.index')->with('success', $message);
    }
}
