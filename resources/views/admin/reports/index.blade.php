@extends('layouts.admin.app')

@section('title', 'Business reports')
@section('page-heading', 'Business reports')

@section('content')
    <div class="page-heading">
        <div><h1>Business reports</h1><p>Membership payments are counted when payment is recorded in membership history.</p></div>
        <div class="page-heading-actions">
            <a class="admin-btn admin-btn-light" href="{{ route('admin.reports.export', ['type' => 'attendance', 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}"><i class="bi bi-download"></i> Attendance CSV</a>
            <a class="admin-btn admin-btn-light" href="{{ route('admin.reports.export', ['type' => 'members', 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}"><i class="bi bi-download"></i> Members CSV</a>
            <a class="admin-btn" href="{{ route('admin.reports.export', ['type' => 'payments', 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}"><i class="bi bi-download"></i> Payments CSV</a>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.reports.index') }}" class="admin-card mb-4 p-3">
        <div class="row align-items-end g-3">
            <div class="col-sm-4"><label class="admin-form-label" for="report-from">From</label><input class="form-control admin-form-control" type="date" id="report-from" name="from" value="{{ $from->toDateString() }}"></div>
            <div class="col-sm-4"><label class="admin-form-label" for="report-to">To</label><input class="form-control admin-form-control" type="date" id="report-to" name="to" value="{{ $to->toDateString() }}"></div>
            <div class="col-sm-4"><button class="admin-btn" type="submit"><i class="bi bi-funnel"></i> Apply date range</button></div>
        </div>
    </form>

    <div class="row g-3 mb-4">
        <div class="col-sm-6"><div class="stat-card"><div class="stat-top"><span class="stat-label">Revenue in selected period</span><span class="stat-icon"><i class="bi bi-currency-rupee"></i></span></div><div class="stat-value">₹{{ number_format((float) $revenue, 2) }}</div><div class="stat-note">{{ $from->format('M d, Y') }} – {{ $to->format('M d, Y') }}</div></div></div>
        <div class="col-sm-6"><div class="stat-card"><div class="stat-top"><span class="stat-label">Payments recorded</span><span class="stat-icon"><i class="bi bi-receipt"></i></span></div><div class="stat-value">{{ number_format($paymentCount) }}</div><div class="stat-note">Purchases, renewals, and plan switches</div></div></div>
    </div>

    <section class="admin-card">
        <div class="admin-card-header"><div><h2>Membership payment history</h2><p>Payment totals are based on recorded membership history entries.</p></div></div>
        <div class="table-responsive"><table class="table admin-table">
            <thead><tr><th>Member</th><th>Plan</th><th>Type</th><th>Date recorded</th><th>Duration</th><th>Amount</th></tr></thead>
            <tbody>
                @forelse ($payments as $payment)
                    <tr>
                        <td>@if ($payment->user)<a class="entity-name text-decoration-none" href="{{ route('admin.user-management.show', $payment->user) }}">{{ $payment->user->name }}</a><span class="entity-meta">{{ $payment->user->email }}</span>@else Member account removed @endif</td>
                        <td>{{ $payment->plan_name }}</td><td>{{ ucfirst($payment->event_type) }}</td>
                        <td>{{ $payment->purchased_at?->format('M d, Y g:i A') }}</td>
                        <td>{{ $payment->duration_months }} {{ \Illuminate\Support\Str::plural('month', $payment->duration_months) }}</td>
                        <td>₹{{ number_format((float) $payment->final_price, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="table-empty"><i class="bi bi-receipt-cutoff"></i>No recorded payments in this date range.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        @if ($payments->hasPages())<div class="admin-pagination">{{ $payments->links('pagination.admin') }}</div>@endif
    </section>
@endsection
