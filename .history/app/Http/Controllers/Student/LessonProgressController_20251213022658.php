<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Merchant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LessonProgressController extends Controller
{
    public function update(Request $request, Merchant $merchant, Lesson $lesson)
    {
        $user = Auth::guard('student')->user();

        abort_if((int) $lesson->merchant_id !== (int) $merchant->id, 404);

        $data = $request->validate([
            'watched_seconds' => ['required', 'integer', 'min:0'],
            'duration_seconds' => ['required', 'integer', 'min:1'],
            'last_position_seconds' => ['required', 'integer', 'min:0'],
        ]);

        $percent = min(100, (float) round(($data['watched_seconds'] / $data['duration_seconds']) * 100, 2));

        $progress = LessonProgress::firstOrCreate(
            ['user_id' => $user->id, 'lesson_id' => $lesson->id],
            []
        );

        $progress->watched_seconds = max((int) $progress->watched_seconds, (int) $data['watched_seconds']);
        $progress->last_position_seconds = (int) $data['last_position_seconds'];
        $progress->watched_percent = max((float) $progress->watched_percent, $percent);

        if ($progress->watched_percent >= 100 && ! $progress->video_completed_at) {
            $progress->video_completed_at = now();
        }

        if ($progress->video_completed_at && (!$lesson->require_quiz_pass || $progress->quiz_passed_at)) {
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
