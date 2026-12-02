@extends('layouts.admin.app')

@section('title', 'Renewal follow-ups')
@section('page-heading', 'Renewal follow-ups')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Membership renewal follow-ups</h1>
            <p>Review upcoming expiries, expired memberships, and members who have not visited recently. Open WhatsApp to send a prefilled message.</p>
        </div>
        <form method="GET" action="{{ route('admin.renewals.index') }}" class="attendance-period-filter">
            <label for="renewal-status">Show members</label>
            <select id="renewal-status" name="status" class="form-select admin-form-control" onchange="this.form.submit()">
                <option value="expiring" @selected($status === 'expiring')>Expiring in 30 days ({{ $counts['expiring'] }})</option>
                <option value="expired" @selected($status === 'expired')>Expired ({{ $counts['expired'] }})</option>
                <option value="inactive" @selected($status === 'inactive')>No visits in 30 days ({{ $counts['inactive'] }})</option>
                <option value="all" @selected($status === 'all')>Expiring or expired</option>
            </select>
        </form>
    </div>

    <div class="row g-3 mb-4">
        @foreach ([['Expiring in 30 days', $counts['expiring'], 'bi-hourglass-split'], ['Expired memberships', $counts['expired'], 'bi-calendar-x'], ['No visits in 30 days', $counts['inactive'], 'bi-person-exclamation']] as [$label, $count, $icon])
            <div class="col-sm-6 col-xl-4"><div class="stat-card"><div class="stat-top"><span class="stat-label">{{ $label }}</span><span class="stat-icon"><i class="bi {{ $icon }}"></i></span></div><div class="stat-value">{{ number_format($count) }}</div></div></div>
        @endforeach
    </div>

    @if ((int) Auth::user()->role === 1)
        <form method="POST" action="{{ route('admin.renewals.settings') }}" class="admin-card mb-4 p-3">
            @csrf
            <div class="row align-items-end g-3">
                <div class="col-md-8"><label class="admin-form-label" for="inactive-days">Inactive member follow-up gap</label><select id="inactive-days" name="inactive_days" class="form-select admin-form-control"><option value="7" @selected($inactiveDays === 7)>7 days</option><option value="14" @selected($inactiveDays === 14)>14 days</option><option value="30" @selected($inactiveDays === 30)>30 days</option></select><small class="entity-meta">Members with an active membership and no check-in during this period appear under inactive follow-ups.</small></div>
                <div class="col-md-4"><button type="submit" class="admin-btn"><i class="bi bi-save"></i> Save follow-up gap</button></div>
            </div>
        </form>
    @endif

    <section class="admin-card">
        <div class="admin-card-header"><div><h2>Member follow-up list</h2><p>Messages open in WhatsApp for staff review. Opening or editing a message does not create a follow-up record.</p></div></div>
        <div class="table-responsive">
            <table class="table admin-table">
                <thead><tr><th>Member</th><th>Plan</th><th>Expires</th><th>Last visit</th><th>WhatsApp</th></tr></thead>
                <tbody>
                    @forelse ($members as $member)
                        @php
                            $whatsappPhone = preg_replace('/\D+/', '', $member->phone ?? '');
                            $planName = $member->membershipPlan?->name ?? 'gym';
                            $expiryLabel = $member->membership_expires_at?->isPast() ? 'expired on' : 'expires on';
                            $whatsappMessage = "Hi {$member->name}, your {$planName} membership at NR Fitness {$expiryLabel} ".$member->membership_expires_at?->format('M d, Y').". Please contact the gym if you would like to renew. We hope to see you soon.";
                        @endphp
                        <tr>
                            <td><a class="entity-name text-decoration-none" href="{{ route('admin.user-management.show', $member) }}">{{ $member->name }}</a><span class="entity-meta">{{ $member->email }}</span><span class="entity-meta">{{ $member->phone ?: 'WhatsApp number not added' }}</span></td>
                            <td>{{ $member->membershipPlan?->name ?? '—' }}</td>
                            <td>{{ $member->membership_expires_at?->format('M d, Y') ?? '—' }}<span class="entity-meta">{{ $member->membership_expires_at?->isPast() ? 'Expired' : $member->membership_expires_at?->diffForHumans() }}</span></td>
                            <td>{{ $member->attendance_records_max_checked_in_at ? \Illuminate\Support\Carbon::parse($member->attendance_records_max_checked_in_at)->format('M d, Y') : 'Never visited' }}</td>
                            <td>
                                @if ($whatsappPhone)
                                    <div class="d-flex flex-column gap-2" style="min-width: 200px">
                                        <input class="form-control admin-form-control" type="text" data-whatsapp-note maxlength="500" placeholder="Optional message note" aria-label="Optional WhatsApp message note for {{ $member->name }}">
                                        <a class="admin-btn admin-btn-light btn-sm" data-whatsapp-link data-phone="{{ $whatsappPhone }}" data-base-message="{{ $whatsappMessage }}" href="https://wa.me/{{ $whatsappPhone }}?text={{ rawurlencode($whatsappMessage) }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> Open WhatsApp</a>
                                        <small class="entity-meta">Review and send in WhatsApp. Nothing is saved here.</small>
                                    </div>
                                @else
                                    <a class="entity-meta" href="{{ route('admin.user-management.index', ['search' => $member->email]) }}">Add a phone number to enable WhatsApp</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="table-empty"><i class="bi bi-emoji-smile"></i>No members match this follow-up filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($members->hasPages())<div class="admin-pagination">{{ $members->links('pagination.admin') }}</div>@endif
    </section>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-whatsapp-note]').forEach(function (input) {
            input.addEventListener('input', function () {
                const link = input.parentElement.querySelector('[data-whatsapp-link]');
                const note = input.value.trim();
                const baseMessage = link.dataset.baseMessage;
                const message = note ? baseMessage + '\n\n' + note : baseMessage;
                link.href = 'https://wa.me/' + link.dataset.phone + '?text=' + encodeURIComponent(message);
            });
        });
    </script>
@endpush
