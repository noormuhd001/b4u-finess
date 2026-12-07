@extends('layouts.app')

@section('title', 'Membership')

@section('content')
    @php
        $isMembershipActive = $user->hasActiveMembership();
        $isPaymentReceived = ($user->cash_payment_status ?? 'pending') === 'received';
        $membershipStatus = $isMembershipActive ? 'Active' : ($isPaymentReceived ? 'Expired' : 'Payment pending');
        $pendingSwitchRequest = $switchRequests->firstWhere('status', 'pending');
        $latestPurchase = $history->first();
        $durationMonths = (int) ($user->membership_duration_months ?: 1);
        $planPrice = (float) ($user->membership_original_price ?: (($user->membershipPlan?->price ?? 0) * $durationMonths));
        $amountDue = (float) ($user->membership_final_price ?: max(0, $planPrice - (float) ($user->membership_discount_amount ?? 0)));
        $daysLeft = $user->membership_expires_at ? max(0, now()->startOfDay()->diffInDays($user->membership_expires_at->copy()->startOfDay(), false)) : null;
    @endphp

    <div class="container membership-page">
        <div class="user-page-heading membership-page-heading">
            <div>
                <h1>Membership</h1>
                <p>Manage your membership, view plan details and purchase history.</p>
            </div>
        </div>

        @if (session('success'))
            <div class="alert alert-success membership-flash"><i class="bi bi-check-circle me-2"></i>{{ session('success') }}</div>
        @endif
        @if (session('error') && $isPaymentReceived)
            <div class="alert alert-warning membership-flash"><i class="bi bi-exclamation-circle me-2"></i>{{ session('error') }}</div>
        @endif

        <section class="member-showcase mb-3" aria-label="Current membership">
            <div class="member-showcase-plan">
                <span class="member-showcase-icon"><i class="bi bi-award-fill"></i></span>
                <div>
                    <span class="member-showcase-eyebrow">Current Membership</span>
                    <h2>{{ $user->membershipPlan?->name ?? 'No plan selected' }}</h2>
                    <p>{{ $user->membershipPlan?->description ?? 'Choose a membership plan to get started.' }}</p>
                </div>
            </div>
            <div class="member-showcase-validity">
                <span class="member-showcase-status {{ $isMembershipActive ? 'is-active' : ($isPaymentReceived ? 'is-expired' : 'is-pending') }}">
                    <i class="bi bi-circle-fill"></i>{{ $membershipStatus }}
                </span>
                <span class="member-showcase-payment"><i class="bi bi-cash-coin"></i>Cash payment {{ ucfirst($user->cash_payment_status ?? 'pending') }}</span>
                <span class="member-showcase-valid-label">Valid Until</span>
                <strong>{{ $user->membership_expires_at?->format('d/m/Y') ?? ($isPaymentReceived ? 'Not active' : 'After payment approval') }}</strong>
                @if ($isMembershipActive && $daysLeft !== null)<small>{{ $daysLeft }} {{ \Illuminate\Support\Str::plural('day', $daysLeft) }} left</small>@endif
            </div>
        </section>

        @if (! $isPaymentReceived)
            <div class="member-payment-callout mb-3">
                <i class="bi bi-info-circle-fill"></i>
                <span>Your membership will activate as soon as the gym owner confirms your cash payment.</span>
            </div>
        @endif

        <section class="member-stat-grid mb-3" aria-label="Membership details">
            <article class="member-stat-card">
                <span class="member-stat-icon"><i class="bi bi-calendar2-check"></i></span>
                <div><small>Plan Purchased On</small><strong>{{ ($latestPurchase?->purchased_at ?? $user->membership_started_at)?->format('d/m/Y') ?? 'Pending approval' }}</strong></div>
            </article>
            <article class="member-stat-card">
                <span class="member-stat-icon"><i class="bi bi-hourglass-split"></i></span>
                <div><small>Plan Duration</small><strong>{{ $user->membership_duration_months ?: 1 }} {{ \Illuminate\Support\Str::plural('month', $user->membership_duration_months ?: 1) }}</strong></div>
            </article>
            <article class="member-stat-card">
                <span class="member-stat-icon"><i class="bi bi-credit-card"></i></span>
                <div><small>{{ $isPaymentReceived ? 'Amount Paid' : 'Amount Due' }}</small><strong>₹{{ number_format($amountDue, 2) }}</strong></div>
            </article>
            <article class="member-stat-card member-stat-price">
                <span class="member-stat-icon"><i class="bi bi-tag"></i></span>
                <div>
                    <small>Plan Price</small>
                    <strong>
                        @if ((float) ($user->membership_discount_amount ?? 0) > 0)
                            <del>₹{{ number_format($planPrice, 2) }}</del>
                        @endif
                        <span>₹{{ number_format($amountDue, 2) }}</span>
                    </strong>
                    @if ((float) ($user->membership_discount_amount ?? 0) > 0)
                        <em>Saved ₹{{ number_format((float) $user->membership_discount_amount, 2) }}</em>
                    @endif
                </div>
            </article>
        </section>

        @if ($user->membershipPlan?->features || $user->trainer)
            <section class="member-features-card mb-3">
                <h3>Included with your plan</h3>
                <div class="member-feature-items">
                    @foreach (($user->membershipPlan?->features ?? []) as $feature)
                        <span><i class="bi bi-check-circle-fill"></i>{{ $feature }}</span>
                    @endforeach
                    @if ($user->trainer)
                        <span><i class="bi bi-check-circle-fill"></i>Personal trainer: {{ $user->trainer->name }}</span>
                    @endif
                </div>
            </section>
        @endif

        <section class="member-renew-banner mb-3">
            <span class="member-renew-icon"><i class="bi bi-arrow-repeat"></i></span>
            <div class="member-renew-copy">
                @if ($pendingSwitchRequest)
                    <h3>{{ ucfirst($pendingSwitchRequest->request_type) }} awaiting approval</h3>
                    <p>{{ $pendingSwitchRequest->requested_plan_name }} · {{ $pendingSwitchRequest->duration_months }} {{ \Illuminate\Support\Str::plural('month', $pendingSwitchRequest->duration_months) }} · ₹{{ number_format((float) $pendingSwitchRequest->quoted_amount, 2) }}. The owner will activate it after confirming cash payment.</p>
                @elseif (! $isPaymentReceived)
                    <h3>Payment approval pending</h3>
                    <p>Pay your signup amount at the gym. Your membership will activate when the owner confirms it.</p>
                @elseif ($isMembershipActive)
                    <h3>Renew your membership</h3>
                    <p>Keep your fitness journey moving. Renew your current plan before it expires.</p>
                @else
                    <h3>Renew or switch your membership</h3>
                    <p>Choose your current plan to renew, or select another plan to switch.</p>
                @endif
            </div>
            @if (! $pendingSwitchRequest && $isPaymentReceived && $plans->isNotEmpty())
                <button class="member-renew-button" type="button" data-bs-toggle="modal" data-bs-target="#membershipRequestModal">
                    {{ $isMembershipActive ? 'Renew Plan' : 'Renew or Switch' }} <i class="bi bi-arrow-right"></i>
                </button>
            @endif
        </section>

        @if ($switchRequests->where('status', 'rejected')->isNotEmpty())
            <section class="member-rejected-requests mb-3" aria-label="Previous requests">
                @foreach ($switchRequests->where('status', 'rejected')->take(2) as $switchRequest)
                    <span><i class="bi bi-info-circle me-1"></i>{{ ucfirst($switchRequest->request_type) }} request for {{ $switchRequest->requested_plan_name }} was declined on {{ $switchRequest->created_at->format('d/m/Y') }}.</span>
                @endforeach
            </section>
        @endif

        <section class="member-history-card" id="membership-history">
            <div class="member-history-heading">
                <div><h2>Purchase History</h2><p>Confirmed payments and membership periods</p></div>
                <span>{{ $history->total() }} {{ \Illuminate\Support\Str::plural('record', $history->total()) }}</span>
            </div>
            <form class="member-history-filters" method="GET" action="{{ route('membership.index') }}">
                <div>
                    <label for="purchased-from">From</label>
                    <input id="purchased-from" name="purchased_from" type="date" value="{{ request('purchased_from') }}">
                </div>
                <div>
                    <label for="purchased-to">To</label>
                    <input id="purchased-to" name="purchased_to" type="date" value="{{ request('purchased_to') }}">
                </div>
                <button type="submit"><i class="bi bi-funnel me-1"></i>Filter</button>
                @if (request()->filled('purchased_from') || request()->filled('purchased_to'))
                    <a href="{{ route('membership.index') }}">Clear</a>
                @endif
                @error('purchased_to')<span class="member-filter-error">{{ $message }}</span>@enderror
            </form>
            @if ($history->isEmpty())
                <div class="member-history-empty">
                    <i class="bi bi-receipt-cutoff"></i>
                    @if (request()->filled('purchased_from') || request()->filled('purchased_to'))
                        <strong>No purchases match those dates</strong>
                        <p>Try a wider date range or clear the filters.</p>
                    @else
                        <strong>No confirmed payments yet</strong>
                        <p>Purchase and renewal records will appear here after payment is approved.</p>
                    @endif
                </div>
            @else
                <div class="table-responsive">
                    <table class="member-history-table">
                        <thead><tr><th>Type</th><th>Plan</th><th>Purchased On</th><th>Valid Period</th><th>Duration</th><th>Discount</th><th>Paid</th></tr></thead>
                        <tbody>
                            @foreach ($history as $record)
                                <tr>
                                    <td><span class="member-history-type">{{ ucfirst($record->event_type) }}</span></td>
                                    <td><strong>{{ $record->plan_name }}</strong></td>
                                    <td>{{ $record->purchased_at?->format('d/m/Y') }}</td>
                                    <td>{{ $record->starts_at?->format('d/m/Y') }} – {{ $record->expires_at?->format('d/m/Y') ?? '—' }}</td>
                                    <td>{{ $record->duration_months }} {{ \Illuminate\Support\Str::plural('month', $record->duration_months) }}</td>
                                    <td>₹{{ number_format((float) ($record->discount_amount ?? 0), 2) }}{{ $record->offer_title ? ' · '.$record->offer_title : '' }}</td>
                                    <td><strong>₹{{ number_format((float) ($record->final_price ?? 0), 2) }}</strong></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($history->hasPages())<div class="member-history-pagination">{{ $history->links() }}</div>@endif
            @endif
        </section>
    </div>

    @if (! $pendingSwitchRequest && $isPaymentReceived && $plans->isNotEmpty())
        <div class="modal fade" id="membershipRequestModal" tabindex="-1" aria-labelledby="membershipRequestTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('membership.switch-request') }}" class="modal-content member-request-modal">
                    @csrf
                    <div class="modal-header">
                        <div><h2 id="membershipRequestTitle">{{ $isMembershipActive ? 'Renew your plan' : 'Renew or switch plan' }}</h2><p>{{ $isMembershipActive ? 'Your renewal starts after your current expiry.' : 'Choose a plan and duration.' }}</p></div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label" for="switch-membership-plan">Membership plan</label>
                        <select class="form-select @error('membership_plan_id') is-invalid @enderror" id="switch-membership-plan" name="membership_plan_id" required>
                            @foreach ($plans as $plan)
                                @if (! $isMembershipActive || (int) $plan->id === (int) $user->membership_plan_id)
                                    <option value="{{ $plan->id }}" data-price="{{ $plan->price }}" @selected(old('membership_plan_id', $isMembershipActive ? $user->membership_plan_id : null) == $plan->id)>
                                        {{ $plan->name }}{{ (int) $plan->id === (int) $user->membership_plan_id ? ' · Current plan' : '' }} · ₹{{ number_format((float) $plan->price, 2) }} / month
                                    </option>
                                @endif
                            @endforeach
                        </select>
                        @error('membership_plan_id')<div class="invalid-feedback">{{ $message }}</div>@enderror

                        <label class="form-label mt-3" for="switch-membership-duration">Duration</label>
                        <select class="form-select @error('duration_months') is-invalid @enderror" id="switch-membership-duration" name="duration_months" required>
                            @foreach ([1, 3, 6, 12] as $months)
                                <option value="{{ $months }}" @selected(old('duration_months', $user->membership_duration_months ?: 1) == $months)>{{ $months }} {{ \Illuminate\Support\Str::plural('month', $months) }}</option>
                            @endforeach
                        </select>
                        @error('duration_months')<div class="invalid-feedback">{{ $message }}</div>@enderror

                        <div class="member-modal-amount"><span>Cash payment at the gym</span><strong id="membership-request-amount">Choose a plan</strong></div>
                        <p class="member-modal-note"><i class="bi bi-info-circle me-1"></i>The gym owner activates the membership after confirming the cash payment.</p>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                        <button class="member-renew-button" type="submit">Send request <i class="bi bi-arrow-right"></i></button>
                    </div>
                </form>
            </div>
        </div>

        <script>
            (() => {
                const planSelect = document.getElementById('switch-membership-plan');
                const durationSelect = document.getElementById('switch-membership-duration');
                const amount = document.getElementById('membership-request-amount');
                const currency = new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR' });

                const updateAmount = () => {
                    const price = Number(planSelect.selectedOptions[0]?.dataset.price);
                    amount.textContent = price > 0 ? currency.format(price * Number(durationSelect.value)) : 'Choose a plan';
                };

                planSelect.addEventListener('change', updateAmount);
                durationSelect.addEventListener('change', updateAmount);
                updateAmount();

                @if ($errors->has('membership_plan_id') || $errors->has('duration_months'))
                    new bootstrap.Modal(document.getElementById('membershipRequestModal')).show();
                @endif
            })();
        </script>
    @endif
@endsection
