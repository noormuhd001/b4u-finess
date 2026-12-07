<?php

namespace App\Http\Controllers\Progress;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProgressStoreRequest;
use App\Models\Badges;
use App\Models\AttendanceRecord;
use App\Models\Progress;
use App\Models\ProgressLog;
use App\Models\User;
use App\Models\Workout;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class ProgressController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            $today = Carbon::today()->toDateString();
            $progress = Progress::where('user_id', Auth::id())
                ->whereDate('workout_on', $today)
                ->with('logs.workout')
                ->first();
            $parts = Workout::select('body_part')->distinct()->pluck('body_part');
            $workouts = Workout::get();

            $todaysLogs = $progress ? $progress->logs : null;
            $totalKcal = $progress ? $progress->avg_kcal_burned : null;

            return view('progress.index', compact('progress', 'parts', 'workouts', 'todaysLogs', 'totalKcal'));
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
    public function store(ProgressStoreRequest $request)
    {
        try {
            $userId = Auth::id();
            $validated = $request->validated();

            [$earnedBadges, $autoCheckedIn] = DB::transaction(function () use ($validated, $userId) {
                User::query()->lockForUpdate()->findOrFail($userId);
                $progress = Progress::where('user_id', $userId)
                    ->whereDate('workout_on', $validated['workout_on'])
                    ->lockForUpdate()
                    ->first();

                if ($progress) {
                    $progress->update(['current_weight' => $validated['weight']]);
                } else {
                    $progress = Progress::create([
                        'user_id' => $userId,
                        'current_weight' => $validated['weight'],
                        'workout_on' => $validated['workout_on'],
                        'avg_kcal_burned' => 0,
                    ]);
                }

                $totalKcal = (float) $progress->logs()->sum('kcal_burned');

                foreach ($validated['workouts_completed'] as $log) {
                    $workout = Workout::findOrFail($log['workout_id']);
                    $sets = $log['sets'];
                    $reps = $log['reps'];
                    $weight = $log['weight'] ?? 0;

                    $kcal = $weight * $reps * $sets * 0.1;
                    $totalKcal += $kcal;

                    ProgressLog::create([
                        'progress_id' => $progress->id,
                        'user_id' => $userId,
                        'workout_id' => $workout->id,
                        'set_number' => $sets,
                        'reps' => $reps,
                        'weight' => $weight,
                        'kcal_burned' => $kcal,
                    ]);
                }

                $progress->update(['avg_kcal_burned' => $totalKcal]);

                $earnedBadges = $this->checkAndAssignBadges(
                    $userId,
                    $validated['workouts_completed'],
                    $validated['workout_on']
                );

                $workoutDate = Carbon::parse($validated['workout_on'])->toDateString();
                $autoCheckedIn = false;
                if ($workoutDate === Carbon::today()->toDateString()
                    && ! AttendanceRecord::where('user_id', $userId)->whereDate('check_in_date', $workoutDate)->exists()) {
                    AttendanceRecord::create([
                        'user_id' => $userId,
                        'check_in_date' => $workoutDate,
                        'checked_in_at' => now(),
                    ]);
                    $autoCheckedIn = true;
                }

                return [$earnedBadges, $autoCheckedIn];
            });

            $successMessage = $autoCheckedIn
                ? 'Workout added successfully and you are checked in for today!'
                : 'Workout added successfully!';
            if ($earnedBadges->isNotEmpty()) {
                return redirect()->route('progress.index')->with([
                    'success' => $successMessage,
                    'earned_badges' => $earnedBadges,
                ]);
            }

            return redirect()->route('progress.index')->with('success', $successMessage);
        } catch (\Exception $e) {
            report($e);
            return back()->with('error', 'Something went wrong: ' . $e->getMessage());
        }
    }

    private function checkAndAssignBadges($userId, $workoutsCompleted, string $workoutOn)
    {
        $user = User::findOrFail($userId);
        $badgeIdsToAttach = [];

        // First Workout
        $firstBadge = Badges::where('name', 'First Workout')->first();
        if ($firstBadge && !$user->badges()->where('badge_id', $firstBadge->id)->exists()) {
            $badgeIdsToAttach[] = $firstBadge->id;
        }

        $streakEnd = Carbon::parse($workoutOn)->startOfDay();
        $streakStart = $streakEnd->copy()->subDays(6);
        $streakDays = Progress::where('user_id', $userId)
            ->whereBetween('workout_on', [$streakStart, $streakEnd->copy()->endOfDay()])
            ->pluck('workout_on')
            ->map(fn ($workoutDate) => Carbon::parse($workoutDate)->toDateString())
            ->unique();

        $consistencyBadge = Badges::where('name', 'Consistency King')->first();
        if ($consistencyBadge && $streakDays->count() === 7 && !$user->badges()->where('badge_id', $consistencyBadge->id)->exists()) {
            $badgeIdsToAttach[] = $consistencyBadge->id;
        }

        // Strength Beast (≥100kg lift)
        foreach ($workoutsCompleted as $log) {
            if (($log['weight'] ?? 0) >= 100) {
                $strengthBadge = Badges::where('name', 'Strength Beast')->first();
                if ($strengthBadge && !$user->badges()->where('badge_id', $strengthBadge->id)->exists()) {
                    $badgeIdsToAttach[] = $strengthBadge->id;
                }
                break;
            }
        }

        // Attach new badges
        if (!empty($badgeIdsToAttach)) {
            $user->badges()->attach($badgeIdsToAttach);
            return Badges::whereIn('id', $badgeIdsToAttach)
                ->select('name', 'description', 'icon')
                ->get();
        }

        return collect(); // empty collection
    }

    public function track()
    {
        try {
            $progressList = Progress::where('user_id', Auth::id())
                ->orderBy('workout_on', 'desc')
                ->get();

            return view('progress.track', compact('progressList'));
        } catch (Exception $e) {
            report($e);
            return back()->with('error', 'Something went wrong. Please try again.');
        }
    }

    public function trackDetailById(Progress $progress)
    {
        $progress = Auth::user()->progress()->findOrFail($progress->id);

        try {
            $logs = $progress->logs()->with('workout')->get();
            return view('progress.trackDetail', compact('progress', 'logs'));
        } catch (Exception $e) {
            report($e);
            return back()->with('error', 'Something went wrong. Please try again.');
        }
    }


    public function export(Request $request)
    {
        try {
            $user = Auth::user();

            $query = Progress::where('user_id', $user->id)
                ->with(['logs.workout']);

            if ($request->filled('start_date')) {
                $query->whereDate('workout_on', '>=', $request->start_date);
            }

            if ($request->filled('end_date')) {
                $query->whereDate('workout_on', '<=', $request->end_date);
            }

            $progressList = $query->get();

            $pdf = Pdf::loadView('progress.export_pdf', [
                'user' => $user,
                'progressList' => $progressList,
            ]);

            return $pdf->download('progress_report.pdf');
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to export: ' . $e->getMessage());
        }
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
