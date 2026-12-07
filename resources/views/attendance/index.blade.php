@extends('layouts.app')

@section('title', 'Gym attendance')

@section('content')
    <div class="container">
        <div class="user-page-heading">
            <div>
                <h1>Gym attendance</h1>
                <p>Ask the front desk to confirm your arrival and keep track of your gym visits.</p>
            </div>
            <a class="btn btn-outline-secondary" href="{{ route('dashboard') }}"><i class="bi bi-arrow-left"></i> Dashboard</a>
        </div>

        @if (session('success'))
            <div class="alert alert-success"><i class="bi bi-check-circle me-2"></i>{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger"><i class="bi bi-exclamation-circle me-2"></i>{{ session('error') }}</div>
        @endif

        <div class="row g-4 mb-4">
            <div class="col-12">
                <section class="card attendance-checkin-card h-100">
                    <div class="card-body p-4 p-lg-5">
                        <span class="attendance-icon"><i class="bi bi-geo-alt"></i></span>
                        <h2 class="h4 mt-3">Ready to train?</h2>
                        @if ($checkedInToday)
                            <p class="text-muted">You’re checked in for today. Have a great workout!</p>
                            <button class="btn btn-primary" type="button" disabled><i class="bi bi-check2-circle"></i> Checked in today</button>
                        @elseif ($canCheckIn)
                            <p class="text-muted">Check in when you arrive. Logging a workout today also checks you in automatically.</p>
                            <form method="POST" action="{{ route('attendance.check-in') }}">
                                @csrf
                                <button class="btn btn-primary" type="submit"><i class="bi bi-person-check"></i> Check in now</button>
                            </form>
                        @else
                            <p class="text-muted mb-3">Your membership must be paid and current before you can check in.</p>
                            @if ($user->cash_payment_status !== 'received')
                                <span class="state-badge inactive"><i class="bi bi-cash-coin"></i> Payment pending</span>
                            @elseif (! $user->membershipPlan)
                                <span class="state-badge inactive"><i class="bi bi-card-checklist"></i> No plan assigned</span>
                            @else
                                <span class="state-badge inactive"><i class="bi bi-clock-history"></i> Membership expired</span>
                            @endif
                            <p class="small text-muted mt-3 mb-0">Please speak with the gym manager about your membership.</p>
                        @endif
                    </div>
                </section>
            </div>
        </div>

        <section class="card">
            <div class="card-body p-4">
                <div class="dashboard-panel-title">
                    <div><h2>Visit history</h2><p>{{ number_format($attendance->total()) }} gym {{ \Illuminate\Support\Str::plural('visit', $attendance->total()) }} recorded</p></div>
                    <span class="soft-badge"><i class="bi bi-calendar-check me-1"></i>{{ $attendance->total() }} {{ \Illuminate\Support\Str::plural('visit', $attendance->total()) }}</span>
                </div>
                @if ($attendance->isEmpty())
                    <div class="py-4 text-center">
                        <span class="today-stat-icon mx-auto mb-3"><i class="bi bi-calendar2-week"></i></span>
                        <h3 class="h6">Your visit history starts here</h3>
                        <p class="text-muted small">Check in when you arrive at the gym to record your first visit.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="progress-table">
                            <thead><tr><th>Visit date</th><th>Check-in time</th><th>Status</th></tr></thead>
                            <tbody>
                                @foreach ($attendance as $record)
                                    <tr>
                                        <td><strong>{{ $record->checked_in_at->format('l, d/m/Y') }}</strong></td>
                                        <td>{{ $record->checked_in_at->format('g:i A') }}</td>
                                        <td><span class="state-badge"><i class="bi bi-check-circle"></i> Checked in</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($attendance->hasPages())
                        <div class="mt-3">{{ $attendance->links() }}</div>
                    @endif
                @endif
            </div>
        </section>
    </div>
@endsection
