<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Badges;
use App\Models\AttendanceRecord;
use App\Models\User;
use App\Models\Workout;
use App\Models\MembershipHistory;
use App\Models\SystemSetting;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {

            $userData = Auth::user();

            $inactiveDays = (int) SystemSetting::getValue('inactive_member_days', '30');
            $stats = [
                'users' => User::count(),
                'active_users' => User::where('status', true)->count(),
                'workouts' => Workout::count(),
                'badges' => Badges::count(),
                'today_check_ins' => AttendanceRecord::whereDate('check_in_date', today())->count(),
                'inactive_members' => User::query()
                    ->where('role', 0)
                    ->where('status', true)
                    ->where('cash_payment_status', 'received')
                    ->whereNotNull('membership_expires_at')
                    ->where('membership_expires_at', '>', now())
                    ->whereDoesntHave('attendanceRecords', function ($query) use ($inactiveDays) {
                        $query->where('checked_in_at', '>=', now()->subDays($inactiveDays));
                    })
                    ->count(),
                'monthly_revenue' => MembershipHistory::whereBetween('purchased_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('final_price'),
                'new_joins' => User::where('role', 0)->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->count(),
                'expiring_soon' => User::where('role', 0)->where('status', true)->where('cash_payment_status', 'received')
                    ->whereBetween('membership_expires_at', [now(), now()->copy()->addDays(30)])->count(),
            ];

            $recentUsers = User::query()->when((int) $userData->role === 3, fn ($query) => $query->where('role', 0))->latest()->limit(8)->get();

            return view('admin.dashboard', compact('userData', 'stats', 'recentUsers', 'inactiveDays'));
        } catch (Exception $e) {
            report($e);
            return back()->with('error', 'Something went wrong. Please try again.');
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
