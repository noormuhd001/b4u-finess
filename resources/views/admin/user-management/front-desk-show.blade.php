@extends('layouts.admin.app')

@section('title', $user->name)
@section('page-heading', 'Member lookup')

@section('content')
    <div class="page-heading"><div><h1>{{ $user->name }}</h1><p>Front-desk membership lookup</p></div><a class="admin-btn admin-btn-light" href="{{ route('admin.user-management.index') }}"><i class="bi bi-arrow-left"></i> Back to members</a></div>
    <section class="admin-card">
        <div class="admin-card-header"><div><h2>Membership and visit status</h2><p>{{ $user->email }}</p></div><span class="state-badge {{ $user->status ? '' : 'inactive' }}">{{ $user->status ? 'Account active' : 'Account paused' }}</span></div>
        <div class="admin-card-body"><div class="row g-3">
            <div class="col-md-4"><span class="entity-meta">Membership plan</span><div class="entity-name">{{ $user->membershipPlan?->name ?? 'No plan assigned' }}</div></div>
            <div class="col-md-4"><span class="entity-meta">Payment status</span><div class="entity-name">{{ ucfirst($user->cash_payment_status ?? 'pending') }}</div></div>
            <div class="col-md-4"><span class="entity-meta">Membership expires</span><div class="entity-name">{{ $user->membership_expires_at?->format('M d, Y') ?? '—' }}</div></div>
            <div class="col-md-4"><span class="entity-meta">Last visit</span><div class="entity-name">{{ $lastAttendance?->checked_in_at?->format('M d, Y g:i A') ?? 'No visits recorded' }}</div></div>
            <div class="col-md-4"><span class="entity-meta">Contact</span><div class="entity-name"><a href="mailto:{{ $user->email }}">{{ $user->email }}</a></div></div>
            <div class="col-md-4"><span class="entity-meta">WhatsApp number</span><div class="entity-name">{{ $user->phone ?: 'Not provided' }}</div></div>
        </div></div>
    </section>
@endsection
