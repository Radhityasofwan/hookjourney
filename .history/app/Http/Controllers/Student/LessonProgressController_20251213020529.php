<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\LessonProgress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LessonProgressController extends Controller
{
    public function update(Request $request, $merchant, Lesson $lesson)
    {
        $m = $request->route('merchant');

        $user = Auth::guard('student')->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        if ((int) $lesson->merchant_id !== (int) $m->id) {
            return response()->json(['message' => 'Lesson not found for this merchant.'], 404);
        }

        $data = $request->validate([
            'watched_seconds' => ['required', 'integer', 'min:0'],
            'duration_seconds' => ['required', 'integer', 'min:1'],
            'last_position_seconds' => ['required', 'integer', 'min:0'],
        ]);

        $percent = min(100, round(($data['watched_seconds'] / $data['duration_seconds']) * 100, 2));

        $progress = LessonProgress::firstOrCreate(
            ['user_id' => $user->id, 'lesson_id' => $lesson->id],
            []
        );

        $progress->watched_seconds = max($progress->watched_seconds, $data['watched_seconds']);
        $progress->last_position_seconds = $data['last_position_seconds'];
        $progress->watched_percent = max($progress->watched_percent, $percent);

        if ($progress->watched_percent >= 100 && ! $progress->video_completed_at) {
            $progress->video_completed_at = now();
        }

        // completed_at jika video selesai dan (quiz tidak wajib / sudah lulus)
        if ($progress->video_completed_at && (! $lesson->require_quiz_pass || $progress->quiz_passed_at)) {
            $progress->completed_at = $progress->completed_at ?? now();
        }

        $progress->save();

        return response()->json([
            'watched_percent' => $progress->watched_percent,
            'video_completed_at' => (bool) $progress->video_completed_at,
            'completed_at' => (bool) $progress->completed_at,
        ]);
    }
}
