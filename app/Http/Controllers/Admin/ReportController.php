<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\MembershipHistory;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $from = isset($filters['from']) ? Carbon::parse($filters['from'])->startOfDay() : Carbon::now()->startOfMonth();
        $to = isset($filters['to']) ? Carbon::parse($filters['to'])->endOfDay() : Carbon::now()->endOfDay();
        $payments = MembershipHistory::query()->with('user:id,name,email')
            ->whereBetween('purchased_at', [$from, $to])->latest('purchased_at')->paginate(20)->withQueryString();
        $revenue = MembershipHistory::query()->whereBetween('purchased_at', [$from, $to])->sum('final_price');
        $paymentCount = MembershipHistory::query()->whereBetween('purchased_at', [$from, $to])->count();

        return view('admin.reports.index', compact('from', 'to', 'payments', 'revenue', 'paymentCount'));
    }

    public function export(Request $request, string $type): StreamedResponse
    {
        abort_unless(in_array($type, ['payments', 'members', 'attendance'], true), 404);
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $from = isset($filters['from']) ? Carbon::parse($filters['from'])->startOfDay() : Carbon::now()->startOfMonth();
        $to = isset($filters['to']) ? Carbon::parse($filters['to'])->endOfDay() : Carbon::now()->endOfDay();

        [$filename, $headers, $rows] = match ($type) {
            'payments' => [
                'payments.csv', ['Member', 'Email', 'Plan', 'Event', 'Paid at', 'Duration (months)', 'Amount'],
                MembershipHistory::query()->with('user:id,name,email')->whereBetween('purchased_at', [$from, $to])->orderBy('purchased_at')->cursor()->map(fn ($row) => [$row->user?->name, $row->user?->email, $row->plan_name, $row->event_type, $row->purchased_at?->format('Y-m-d H:i:s'), $row->duration_months, $row->final_price]),
            ],
            'members' => [
                'members.csv', ['Name', 'Email', 'WhatsApp number', 'Role', 'Account status', 'Plan', 'Payment status', 'Membership expires', 'Joined'],
                User::query()->with('membershipPlan')->whereBetween('created_at', [$from, $to])->orderBy('created_at')->cursor()->map(fn ($row) => [$row->name, $row->email, $row->phone, $row->formatted_role_name, $row->status ? 'Active' : 'Paused', $row->membershipPlan?->name, $row->cash_payment_status, $row->membership_expires_at?->format('Y-m-d'), $row->created_at?->format('Y-m-d H:i:s')]),
            ],
            default => [
                'attendance.csv', ['Member', 'Email', 'Check-in date', 'Check-in time'],
                AttendanceRecord::query()->with('user:id,name,email')->whereBetween('checked_in_at', [$from, $to])->orderBy('checked_in_at')->cursor()->map(fn ($row) => [$row->user?->name, $row->user?->email, $row->checked_in_at?->format('Y-m-d'), $row->checked_in_at?->format('H:i:s')]),
            ],
        };

        return response()->streamDownload(function () use ($headers, $rows): void {
            $file = fopen('php://output', 'w');
            fputcsv($file, $headers);
            foreach ($rows as $row) {
                fputcsv($file, array_map([$this, 'safeCell'], $row));
            }
            fclose($file);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function safeCell(mixed $value): string
    {
        $cell = (string) ($value ?? '');
        return preg_match('/^[=+\-@\t\r]/', $cell) ? "'".$cell : $cell;
    }
}
