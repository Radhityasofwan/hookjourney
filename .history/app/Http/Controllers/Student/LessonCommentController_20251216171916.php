<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\LessonComment;
use App\Models\Merchant;
use App\Models\Membership;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Filament\Notifications\Notification;
use Filament\Notifications\Actions\Action;

class LessonCommentController extends Controller
{
    public function store(Request $request, Merchant $merchant, Lesson $lesson)
    {
        $user = Auth::guard('student')->user();
        abort_unless($user, 401);

        // Cek apakah punya akses course (Security Layer)
        $hasAccess = Membership::where('merchant_id', $merchant->id)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->exists();
            
        if (!$hasAccess) abort(403);

        $request->validate([
            'body' => 'required|string|max:1000',
        ]);

        $comment = LessonComment::create([
            'merchant_id' => $merchant->id,
            'lesson_id' => $lesson->id,
            'user_id' => $user->id,
            'body' => $request->body,
            'is_merchant_reply' => false,
        ]);

        // --- NOTIFIKASI KE MERCHANT (Filament) ---
        // Mengirim notifikasi database ke user pemilik merchant
        try {
            $merchantOwner = \App\Models\User::find($merchant->owner_user_id);
            if ($merchantOwner) {
                Notification::make()
                    ->title('Pertanyaan Baru')
                    ->body("{$user->name} bertanya di lesson: {$lesson->title}")
                    ->actions([
                        Action::make('view')
                            ->button()
                            ->url(fn() => route('filament.merchant.resources.lesson-comments.index', ['tenant' => $merchant->id]), shouldOpenInNewTab: true),
                    ])
                    ->sendToDatabase($merchantOwner);
            }
        } catch (\Exception $e) {
            // Ignore notification error agar tidak ganggu flow student
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'user_name' => $user->name,
                'avatar' => 'https://ui-avatars.com/api/?name='.urlencode($user->name).'&background=random',
                'body' => $comment->body,
                'created_at' => 'Baru saja',
            ]
        ]);
    }
}