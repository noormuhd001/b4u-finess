<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\ProgressLog;
use App\Models\User;
use App\Models\Workout;
use Illuminate\Http\JsonResponse;

class ApiController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['workouts' => Workout::query()->get()]);
    }

    public function dashboardDetails(): JsonResponse
    {
        $topLifters = ProgressLog::query()
            ->leftJoin('workouts as w', 'progress_logs.workout_id', '=', 'w.id')
            ->leftJoin('users as u', 'progress_logs.user_id', '=', 'u.id')
            ->where('u.status', true)
            ->where('u.role', 0)
            ->addSelect('u.name as user_name')
            ->addSelect('w.workout_name', 'progress_logs.weight', 'progress_logs.set_number', 'progress_logs.reps')
            ->orderByDesc('progress_logs.weight')
            ->limit(5)
            ->get()
            ->map(function ($record) {
                $nameParts = preg_split('/\s+/', trim((string) $record->user_name), -1, PREG_SPLIT_NO_EMPTY);
                $record->member_initials = strtoupper(mb_substr($nameParts[0] ?? 'M', 0, 1).(count($nameParts) > 1 ? mb_substr($nameParts[count($nameParts) - 1], 0, 1) : ''));
                unset($record->user_name);

                return $record;
            });

        return response()->json([
            'workoutCount' => Workout::query()->count(),
            'userCount' => User::query()->where('status', true)->where('role', 0)->count(),
            'topLifters' => $topLifters,
        ]);
    }
}
