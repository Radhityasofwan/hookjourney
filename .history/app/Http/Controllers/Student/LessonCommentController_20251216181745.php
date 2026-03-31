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
    // Kirim Komentar Baru (Parent)
    public function store(Request $request, Merchant $merchant, Lesson $lesson)
    {
        $user = Auth::guard('student')->user();
        abort_unless($user, 401);
        $this->checkAccess($merchant, $user);

        // RATE LIMIT: Max 2 Komentar Utama per Lesson
        $count = LessonComment::where('lesson_id', $lesson->id)
            ->where('user_id', $user->id)
            ->whereNull('parent_id')
            ->count();

        if ($count >= 2) {
            return response()->json([
                'status' => 'error',
                'message' => 'Batas tercapai: Maksimal 2 pertanyaan per materi.'
            ], 429);
        }

        $request->validate(['body' => 'required|string|max:1000']);

        $comment = LessonComment::create([
            'merchant_id' => $merchant->id,
            'lesson_id' => $lesson->id,
            'user_id' => $user->id,
            'body' => $request->body,
            'is_merchant_reply' => false,
        ]);

        $this->notifyMerchant($merchant, $lesson, $user);

        return response()->json(['status' => 'success', 'data' => $this->formatComment($comment, $user)]);
    }

    // Kirim Balasan (Reply)
    public function reply(Request $request, Merchant $merchant, Lesson $lesson, LessonComment $parent)
    {
        $user = Auth::guard('student')->user();
        abort_unless($user, 401);
        $this->checkAccess($merchant, $user);

        // RATE LIMIT: Max 2 Balasan per Lesson
        $count = LessonComment::where('lesson_id', $lesson->id)
            ->where('user_id', $user->id)
            ->whereNotNull('parent_id')
            ->count();

        if ($count >= 2) {
            return response()->json([
                'status' => 'error',
                'message' => 'Batas tercapai: Maksimal 2 balasan per materi.'
            ], 429);
        }

        $request->validate(['body' => 'required|string|max:1000']);

        $comment = LessonComment::create([
            'merchant_id' => $merchant->id,
            'lesson_id' => $lesson->id,
            'user_id' => $user->id,
            'parent_id' => $parent->id,
            'body' => $request->body,
            'is_merchant_reply' => false,
        ]);

        // Opsional: Notifikasi ke pemilik komentar asli jika bukan dirinya sendiri
        // ...

        return response()->json(['status' => 'success', 'data' => $this->formatComment($comment, $user)]);
    }

    // [NEW] Hapus Komentar (Restore Quota)
    public function destroy(Request $request, Merchant $merchant, LessonComment $comment)
    {
        $user = Auth::guard('student')->user();
        abort_unless($user, 401);

        // Validasi Kepemilikan: Hanya pemilik yang bisa hapus
        if ($comment->user_id !== $user->id) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        // Hapus record (otomatis quota kembali karena count() berkurang)
        $comment->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Komentar berhasil dihapus.'
        ]);
    }

    // Helper: Format data untuk JSON response (Frontend update)
    private function formatComment($comment, $user)
    {
        return [
            'id' => $comment->id,
            'user_name' => $user->name,
            'avatar' => $user->avatar_url ?: 'https://ui-avatars.com/api/?name='.urlencode($user->name).'&background=random',
            'body' => $comment->body,
            'created_at' => 'Baru saja',
            'user_id' => $user->id,
            'whatsapp' => $user->show_whatsapp ? $user->whatsapp_number : null,
            'email' => $user->email,
        ];
    }

    private function checkAccess($merchant, $user)
    {
        $hasAccess = Membership::where('merchant_id', $merchant->id)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->exists();
        if (!$hasAccess) abort(403);
    }

    private function notifyMerchant($merchant, $lesson, $user)
    {
        try {
            $merchantOwner = \App\Models\User::find($merchant->owner_user_id);
            if ($merchantOwner) {
                Notification::make()
                    ->title('Diskusi Baru')
                    ->body("{$user->name} berkomentar di: {$lesson->title}")
                    ->sendToDatabase($merchantOwner);
            }
        } catch (\Exception $e) {}
    }
}