@extends('layouts.admin.app')

@section('title', $user->name)
@section('page-heading', 'User details')

@section('content')
    <div class="page-heading">
        <div>
            <h1>{{ $user->name }}</h1>
            <p>Account details and activity history for this user.</p>
        </div>
        <div class="page-heading-actions">
            @if ((int) $user->role === 0)
                @if ($checkedInToday)
                    <span class="state-badge"><i class="bi bi-check-circle"></i> Checked in today</span>
                @elseif ($user->hasActiveMembership())
                    <form method="POST" action="{{ route('admin.user-management.check-in', $user) }}">
                        @csrf
                        <button class="admin-btn" type="submit"><i class="bi bi-box-arrow-in-right"></i> Confirm check-in</button>
                    </form>
                @else
                    <span class="state-badge inactive">Check-in unavailable</span>
                @endif
            @endif
            @if ((int) Auth::user()->role === 1 && $user->id !== Auth::id())
                <form method="POST" action="{{ route('admin.user-management.status', $user) }}" data-confirm-title="{{ $user->status ? 'Pause account' : 'Resume account' }}" data-confirm-message="{{ $user->status ? 'Pause' : 'Resume' }} {{ $user->name }}'s account? Paused accounts cannot sign in." data-confirm-label="{{ $user->status ? 'Pause account' : 'Resume account' }}">
                    @csrf @method('PATCH')<input type="hidden" name="status" value="{{ $user->status ? 0 : 1 }}">
                    <button class="admin-btn admin-btn-light" type="submit"><i class="bi bi-{{ $user->status ? 'pause-circle' : 'play-circle' }}"></i> {{ $user->status ? 'Pause account' : 'Resume account' }}</button>
                </form>
                <form method="POST" action="{{ route('admin.user-management.destroy', $user) }}" data-confirm-title="Delete user" data-confirm-message="Permanently delete {{ $user->name }} and their activity records, badge awards, and attendance history?" data-confirm-label="Delete user" data-confirm-variant="danger">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-danger" type="submit"><i class="bi bi-trash"></i> Delete user</button>
                </form>
            @endif
            @if ((int) $user->role === 0 && $user->membershipPlan)
                <button class="admin-btn" type="button" data-bs-toggle="modal" data-bs-target="#recordRenewalModal">
                    <i class="bi bi-arrow-repeat"></i> Record renewal
                </button>
            @endif
            <a class="admin-btn admin-btn-light" href="{{ route('admin.user-management.index') }}"><i class="bi bi-arrow-left"></i> Back to users</a>
        </div>
    </div>

    <section class="admin-card user-detail-card mb-4">
        <div class="user-detail-avatar">{{ strtoupper(substr($user->name, 0, 1)) }}</div>
        <div class="user-detail-info">
            <h2>{{ $user->name }}</h2>
            <p>{{ $user->email }}</p>
            <div class="d-flex flex-wrap gap-2">
                <span class="role-badge">{{ $user->formatted_role_name }}</span>
                <span class="state-badge {{ $user->status ? '' : 'inactive' }}">{{ $user->status ? 'Active account' : 'Paused account' }}</span>
                <span class="soft-badge">Plan: {{ $user->membershipPlan?->name ?? 'Not assigned' }}</span>
                @if ($user->membershipPlan)
                    <span class="soft-badge">{{ $user->membership_duration_months ?: 1 }} {{ \Illuminate\Support\Str::plural('month', $user->membership_duration_months ?: 1) }} · ₹{{ number_format((float) ($user->membership_final_price ?? ($user->membershipPlan->price * ($user->membership_duration_months ?: 1))), 2) }}</span>
                    @if ((float) ($user->membership_discount_amount ?? 0) > 0)
                        <span class="soft-badge">Discount ₹{{ number_format((float) $user->membership_discount_amount, 2) }}{{ $user->membershipOffer ? ' · '.$user->membershipOffer->title : '' }}</span>
                    @endif
                @endif
                <span class="state-badge {{ $user->cash_payment_status === 'received' ? '' : 'inactive' }}">Cash payment {{ $user->cash_payment_status ?? 'pending' }}</span>
                @if ($user->membership_expires_at)
                    <span class="state-badge {{ $user->membership_expires_at->isFuture() ? '' : 'inactive' }}">
                        {{ $user->membership_expires_at->isFuture() ? 'Expires' : 'Expired' }} {{ $user->membership_expires_at->format('M d, Y') }}
                    </span>
                @endif
                <span class="soft-badge">{{ number_format($attendanceCount) }} gym {{ \Illuminate\Support\Str::plural('visit', $attendanceCount) }}</span>
                <span class="soft-badge">Last visit {{ $lastAttendance?->checked_in_at->format('M d, Y') ?? 'never' }}</span>
                <span class="soft-badge">Joined {{ $user->created_at?->format('M d, Y') ?? '—' }}</span>
            </div>
        </div>
    </section>

    @if ((int) $user->role === 0 && $switchRequests->isNotEmpty())
        <section class="admin-card mb-4">
            <div class="admin-card-header">
                <div>
                    <h2>Renewal and switch requests</h2>
                    <p>Confirm cash payment to activate the requested plan, or decline the request.</p>
                </div>
            </div>
            <div class="admin-card-body">
                @foreach ($switchRequests as $switchRequest)
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 py-3 {{ $loop->first ? '' : 'border-top' }}">
                        <div>
                            <strong>{{ ucfirst($switchRequest->request_type) }}: {{ $switchRequest->current_plan_name ?? 'No current plan' }} <i class="bi bi-arrow-right mx-1"></i> {{ $switchRequest->requested_plan_name }}</strong>
                            <div class="entity-meta">{{ $switchRequest->duration_months }} {{ \Illuminate\Support\Str::plural('month', $switchRequest->duration_months) }} · Cash amount ₹{{ number_format((float) $switchRequest->quoted_amount, 2) }} · Requested {{ $switchRequest->created_at->format('M d, Y') }}</div>
                            <span class="state-badge {{ $switchRequest->status === 'pending' ? 'inactive' : '' }} mt-2">{{ ucfirst($switchRequest->status) }}</span>
                            @if ($switchRequest->status === 'approved')
                                <p class="entity-meta mt-2 mb-0">Cash payment confirmed; membership activated {{ $switchRequest->reviewed_at?->format('M d, Y') }}.</p>
                            @elseif ($switchRequest->status !== 'pending')
                                <p class="entity-meta mt-2 mb-0">Reviewed {{ $switchRequest->reviewed_at?->format('M d, Y') }}{{ $switchRequest->reviewer ? ' by '.$switchRequest->reviewer->name : '' }}.</p>
                            @endif
                        </div>
                        @if ($switchRequest->status === 'pending')
                            <div class="d-flex gap-2">
                                <form method="POST" action="{{ route('admin.user-management.membership-switch.review', [$user, $switchRequest]) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="rejected">
                                    <button class="admin-btn admin-btn-light" type="submit">Decline</button>
                                </form>
                                <form method="POST" action="{{ route('admin.user-management.membership-switch.review', [$user, $switchRequest]) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="approved">
                                    <button class="admin-btn" type="submit">Confirm cash &amp; activate</button>
                                </form>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @if ((int) $user->role === 0)
        <section class="admin-card mb-4">
            <div class="admin-card-header">
                <div>
                    <h2>Membership purchase history</h2>
                    <p>Cash payments confirmed for {{ $user->name }}.</p>
                </div>
                <span class="soft-badge">{{ $membershipHistory->count() }} records</span>
            </div>
            <div class="table-responsive">
                <table class="table admin-table">
                    <thead><tr><th>Type</th><th>Plan</th><th>Purchased</th><th>Coverage starts</th><th>Expires</th><th>Duration</th><th>Original</th><th>Discount</th><th>Paid</th></tr></thead>
                    <tbody>
                        @forelse ($membershipHistory as $record)
                            <tr>
                                <td>{{ ucfirst($record->event_type) }}</td>
                                <td>{{ $record->plan_name }}</td>
                                <td>{{ $record->purchased_at?->format('M d, Y') }}</td>
                                <td>{{ $record->starts_at?->format('M d, Y') }}</td>
                                <td>{{ $record->expires_at?->format('M d, Y') ?? '—' }}</td>
                                <td>{{ $record->duration_months }} {{ \Illuminate\Support\Str::plural('month', $record->duration_months) }}</td>
                                <td>₹{{ number_format((float) ($record->original_price ?? 0), 2) }}</td>
                                <td>₹{{ number_format((float) ($record->discount_amount ?? 0), 2) }}{{ $record->offer_title ? ' · '.$record->offer_title : '' }}</td>
                                <td><strong>₹{{ number_format((float) ($record->final_price ?? 0), 2) }}</strong></td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="table-empty">No confirmed membership payments yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if ((int) $user->role === 0)
        <section class="admin-card mb-4">
            <div class="admin-card-header">
                <div>
                    <h2>Personal trainer</h2>
                    <p>Trainer assignments require an active subscription on a plan other than Basic.</p>
                </div>
            </div>
            <div class="admin-card-body trainer-assignment-body">
                @if ($user->trainer)
                    <div class="trainer-assigned-summary">
                        @if ($user->trainer->photo)
                            <img src="{{ asset('storage/'.$user->trainer->photo) }}" alt="" class="trainer-assigned-photo">
                        @else
                            <span class="avatar-initial">{{ strtoupper(substr($user->trainer->name, 0, 1)) }}</span>
                        @endif
                        <div>
                            <strong class="entity-name">{{ $user->trainer->name }}</strong>
                            <span class="entity-meta">{{ $user->trainer->specialty }} · {{ $user->trainer->experience_years }} {{ \Illuminate\Support\Str::plural('year', $user->trainer->experience_years) }} experience</span>
                        </div>
                    </div>
                @endif
                @if ($canAssignTrainer || $user->trainer)
                    <form method="POST" action="{{ route('admin.user-management.trainer', $user) }}" class="trainer-assignment-form">
                        @csrf
                        @method('PATCH')
                        <div class="trainer-assignment-field">
                            <label class="admin-form-label" for="user-trainer">Assign trainer</label>
                            <select class="form-select admin-form-control" id="user-trainer" name="trainer_id">
                                <option value="">No trainer assigned</option>
                                @if ($user->trainer && ! $canAssignTrainer)
                                    <option value="{{ $user->trainer->id }}" selected>{{ $user->trainer->name }} (current)</option>
                                @endif
                                @foreach ($trainers as $trainer)
                                    <option value="{{ $trainer->id }}" @selected($user->trainer_id === $trainer->id)>{{ $trainer->name }} — {{ $trainer->specialty }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button class="admin-btn" type="submit">Save trainer</button>
                    </form>
                    @error('trainer_id')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                @elseif (! $user->trainer)
                    <p class="text-secondary mb-0">This member is not eligible for a trainer. An active non-Basic subscription is required.</p>
                @endif
            </div>
        </section>
    @endif

    @if ((int) $user->role === 0 && $user->membershipPlan)
        <div class="modal fade" id="recordRenewalModal" tabindex="-1" aria-labelledby="recordRenewalTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" method="POST" action="{{ route('admin.user-management.renew', $user) }}">
                    @csrf
                    @method('PATCH')
                    <div class="modal-header">
                        <div>
                            <h2 class="modal-title" id="recordRenewalTitle">Record membership renewal</h2>
                            <p class="text-secondary small mb-0 mt-1">{{ $user->name }} · {{ $user->membershipPlan->name }}</p>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="d-flex align-items-start gap-3">
                            <span class="today-stat-icon flex-shrink-0"><i class="bi bi-cash-coin"></i></span>
                            <div>
                                <p class="mb-2">Confirm that you received the cash payment from this member.</p>
                                <p class="text-secondary small mb-0">
                                    This marks the payment as received and renews the selected subscription duration.
                                    @if ($user->membership_expires_at?->isFuture())
                                        The new period will start after the current expiry date ({{ $user->membership_expires_at->format('M d, Y') }}).
                                    @else
                                        The new period will start today.
                                    @endif
                                </p>
                            </div>
                        </div>
                        <div class="mt-3">
                            <label class="admin-form-label" for="renewal-duration">Subscription duration</label>
                            <select class="form-select admin-form-control" id="renewal-duration" name="duration_months" required>
                                @foreach ([1, 3, 6, 12] as $months)
                                    <option value="{{ $months }}" @selected((int) ($user->membership_duration_months ?: 1) === $months)>{{ $months }} {{ \Illuminate\Support\Str::plural('month', $months) }}</option>
                                @endforeach
                            </select>
                            <p class="entity-meta mt-2 mb-0">₹{{ number_format((float) $user->membershipPlan->price, 2) }} per month. Any offer must be applied by the member at checkout.</p>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="admin-btn admin-btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button class="admin-btn" type="submit"><i class="bi bi-check2-circle"></i> Confirm payment &amp; renew</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <section class="admin-card mb-4">
        <div class="admin-card-header">
            <div><h2>Attendance history</h2><p>{{ number_format($attendance->total()) }} visits in the selected date range.</p></div>
            <form method="GET" action="{{ route('admin.user-management.attendance.pdf', $user) }}" class="d-flex flex-wrap align-items-end gap-2">
                <div><label class="admin-form-label" for="attendance-pdf-from">From</label><input class="form-control admin-form-control" id="attendance-pdf-from" name="from" type="date" value="{{ $attendanceFilters['attendance_from'] ?? '' }}"></div>
                <div><label class="admin-form-label" for="attendance-pdf-to">To</label><input class="form-control admin-form-control" id="attendance-pdf-to" name="to" type="date" value="{{ $attendanceFilters['attendance_to'] ?? '' }}"></div>
                <button class="admin-btn" type="submit"><i class="bi bi-file-earmark-pdf"></i> Export PDF</button>
            </form>
        </div>
        <form method="GET" action="{{ route('admin.user-management.show', $user) }}" class="row align-items-end g-2 px-3 pb-3">
            <div class="col-sm-4"><label class="admin-form-label" for="attendance-filter-from">Filter from</label><input class="form-control admin-form-control" id="attendance-filter-from" name="attendance_from" type="date" value="{{ $attendanceFilters['attendance_from'] ?? '' }}"></div>
            <div class="col-sm-4"><label class="admin-form-label" for="attendance-filter-to">Filter to</label><input class="form-control admin-form-control" id="attendance-filter-to" name="attendance_to" type="date" value="{{ $attendanceFilters['attendance_to'] ?? '' }}"></div>
            <div class="col-sm-4 d-flex gap-2"><button class="admin-btn" type="submit"><i class="bi bi-funnel"></i> Filter dates</button><a class="admin-btn admin-btn-light" href="{{ route('admin.user-management.show', $user) }}">Clear</a></div>
        </form>
        <div class="table-responsive"><table class="table admin-table">
            <thead><tr><th>Date</th><th>Check-in time</th></tr></thead>
            <tbody>
                @forelse ($attendance as $visit)
                    <tr><td>{{ $visit->checked_in_at->format('d/m/Y') }}</td><td>{{ $visit->checked_in_at->format('g:i A') }}</td></tr>
                @empty
                    <tr><td colspan="2" class="table-empty">No attendance records found for this date range.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        @if ($attendance->hasPages())<div class="admin-pagination">{{ $attendance->links('pagination.admin') }}</div>@endif
    </section>

    <section class="admin-card">
        <div class="admin-card-header">
            <div>
                <h2>Activity history</h2>
                <p>{{ number_format($progress->total()) }} workout check-ins recorded for {{ $user->name }}.</p>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table admin-table">
                <thead><tr><th>Workout date</th><th>Weight</th><th>Calories</th><th>Workout sets</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @forelse ($progress as $entry)
                        <tr>
                            <td>{{ $entry->workout_on?->format('M d, Y') ?? '—' }}</td>
                            <td>{{ $entry->current_weight }} kg</td>
                            <td>{{ number_format((float) $entry->avg_kcal_burned) }} kcal</td>
                            <td>{{ $entry->logs->count() }}</td>
                            <td>
                                <div class="table-actions justify-content-end">
                                    <button class="icon-action" type="button" title="View workout sets" aria-label="View workout sets for {{ $entry->workout_on?->format('M d, Y') }}" data-bs-toggle="collapse" data-bs-target="#userProgressLogs{{ $entry->id }}" aria-expanded="false"><i class="bi bi-list-ul"></i></button>
                                    <button class="icon-action" type="button" title="Edit activity" aria-label="Edit activity from {{ $entry->workout_on?->format('M d, Y') }}" data-bs-toggle="modal" data-bs-target="#editUserProgress{{ $entry->id }}"><i class="bi bi-pencil"></i></button>
                                </div>
                            </td>
                        </tr>
                        <tr class="collapse" id="userProgressLogs{{ $entry->id }}">
                            <td colspan="5" class="p-0">
                                <div class="p-3 bg-light">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <span class="admin-form-label mb-0">Workout sets</span>
                                        <span class="entity-meta">{{ $entry->logs->count() }} entries · edits recalculate total calories</span>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table admin-table bg-white">
                                            <thead><tr><th>Workout</th><th>Sets</th><th>Reps</th><th>Weight</th><th>Calories</th><th class="text-end">Action</th></tr></thead>
                                            <tbody>
                                                @forelse ($entry->logs as $log)
                                                    <tr>
                                                        <td>{{ $log->workout?->workout_name ?? 'Deleted workout' }}</td>
                                                        <td>{{ $log->set_number }}</td>
                                                        <td>{{ $log->reps }}</td>
                                                        <td>{{ $log->weight }} kg</td>
                                                        <td>{{ $log->kcal_burned }} kcal</td>
                                                        <td><div class="table-actions justify-content-end"><button class="icon-action" type="button" title="Edit set" aria-label="Edit {{ $log->workout?->workout_name ?? 'workout' }} set" data-bs-toggle="modal" data-bs-target="#editUserProgressLog{{ $log->id }}"><i class="bi bi-pencil"></i></button></div></td>
                                                    </tr>
                                                @empty
                                                    <tr><td colspan="6" class="table-empty">No individual workout sets are recorded.</td></tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </td>
                        </tr>

                    @empty
                        <tr><td colspan="5" class="table-empty"><i class="bi bi-clipboard2-pulse"></i>No activity records are available for this user.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($progress->hasPages())<div class="admin-pagination">{{ $progress->links('pagination.admin') }}</div>@endif
    </section>

    @foreach ($progress as $entry)
        <div class="modal fade" id="editUserProgress{{ $entry->id }}" tabindex="-1" aria-labelledby="editUserProgressTitle{{ $entry->id }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" method="POST" action="{{ route('admin.progress.update', $entry->id) }}">
                    @csrf
                    @method('PUT')
                    <div class="modal-header"><div><h2 class="modal-title" id="editUserProgressTitle{{ $entry->id }}">Edit activity record</h2><p class="text-secondary small mb-0 mt-1">{{ $user->name }} · #{{ $entry->id }}</p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                    <div class="modal-body">
                        <div class="mb-3"><label class="admin-form-label" for="progress-weight{{ $entry->id }}">Current weight (kg)</label><input class="form-control admin-form-control" id="progress-weight{{ $entry->id }}" name="current_weight" type="number" step="0.1" min="0" value="{{ $entry->current_weight }}" required></div>
                        <div class="mb-3"><label class="admin-form-label" for="progress-date{{ $entry->id }}">Workout date</label><input class="form-control admin-form-control" id="progress-date{{ $entry->id }}" name="workout_on" type="date" value="{{ $entry->workout_on?->format('Y-m-d') }}" required></div>
                        <div><label class="admin-form-label" for="progress-calories{{ $entry->id }}">Calories burned</label><input class="form-control admin-form-control" id="progress-calories{{ $entry->id }}" name="avg_kcal_burned" type="number" step="1" min="0" value="{{ $entry->avg_kcal_burned }}" required></div>
                        <p class="entity-meta mt-3">This adjusts the activity summary only; individual workout sets remain unchanged.</p>
                    </div>
                    <div class="modal-footer"><button type="button" class="admin-btn admin-btn-light" data-bs-dismiss="modal">Cancel</button><button class="admin-btn" type="submit">Save changes</button></div>
                </form>
            </div>
        </div>

        @foreach ($entry->logs as $log)
            <div class="modal fade" id="editUserProgressLog{{ $log->id }}" tabindex="-1" aria-labelledby="editUserProgressLogTitle{{ $log->id }}" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <form class="modal-content" method="POST" action="{{ route('admin.progress.logs.update', $log->id) }}">
                        @csrf
                        @method('PUT')
                        <div class="modal-header"><div><h2 class="modal-title" id="editUserProgressLogTitle{{ $log->id }}">Edit workout set</h2><p class="text-secondary small mb-0 mt-1">{{ $log->workout?->workout_name ?? 'Workout' }} · {{ $user->name }}</p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-6"><label class="admin-form-label" for="log-sets{{ $log->id }}">Sets</label><input class="form-control admin-form-control" id="log-sets{{ $log->id }}" name="set_number" type="number" min="1" max="100" value="{{ $log->set_number }}" required></div>
                                <div class="col-6"><label class="admin-form-label" for="log-reps{{ $log->id }}">Reps</label><input class="form-control admin-form-control" id="log-reps{{ $log->id }}" name="reps" type="number" min="0" max="1000" value="{{ $log->reps }}" required></div>
                                <div class="col-6"><label class="admin-form-label" for="log-weight{{ $log->id }}">Weight (kg)</label><input class="form-control admin-form-control" id="log-weight{{ $log->id }}" name="weight" type="number" step="0.1" min="0" max="1000" value="{{ $log->weight }}" required></div>
                                <div class="col-6"><label class="admin-form-label" for="log-kcal{{ $log->id }}">Calories</label><input class="form-control admin-form-control" id="log-kcal{{ $log->id }}" name="kcal_burned" type="number" step="0.1" min="0" value="{{ $log->kcal_burned }}" required></div>
                            </div>
                            <p class="entity-meta mt-3">The activity summary will be recalculated using all recorded sets.</p>
                        </div>
                        <div class="modal-footer"><button type="button" class="admin-btn admin-btn-light" data-bs-dismiss="modal">Cancel</button><button class="admin-btn" type="submit">Save set</button></div>
                    </form>
                </div>
            </div>
        @endforeach
    @endforeach
@endsection
