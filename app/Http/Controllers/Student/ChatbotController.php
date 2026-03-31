<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\ChatbotLog;
use App\Models\Merchant;
use App\Services\ChatbotGroundingService; 
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ChatbotController extends Controller
{
    protected ChatbotGroundingService $localChatbotService; 

    public function __construct(ChatbotGroundingService $localChatbotService)
    {
        $this->localChatbotService = $localChatbotService;
    }

    /**
     * Tampilkan halaman chat.
     */
    public function show(Request $request, Merchant $merchant)
    {
        $user = Auth::guard('student')->user();
        abort_unless($user, 401);
        
        $history = ChatbotLog::where('merchant_id', $merchant->id)
            ->where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->take(20)
            ->get()->reverse();

        return view('student.app.chatbot', compact('merchant', 'history'));
    }

    /**
     * Proses permintaan chat menggunakan KB Lokal.
     */
    public function process(Request $request, Merchant $merchant)
    {
        $user = Auth::guard('student')->user();
        abort_unless($user, 401);

        $request->validate(['prompt' => 'required|string|max:500']);
        $userPrompt = $request->input('prompt');

        $chatAnswer = '';
        $isGrounded = false;

        try {
            // Panggil Service Lokal untuk mendapatkan jawaban
            $chatAnswer = $this->localChatbotService->getAnswer($userPrompt, $merchant);
            
            // Cek apakah jawaban berasal dari KB atau Course Context (bukan fallback)
            $isLocalMatch = !Str::contains($chatAnswer, 'Maaf, saya MentorBot.');

            if (!$isLocalMatch) {
                // Log di laravel.log jika terjadi fallback, menandakan butuh KB baru
                Log::info("CHATBOT FALLBACK needed for Merchant {$merchant->id}. Prompt: '{$userPrompt}'");
            }

            // 1. Simpan Log
            ChatbotLog::create([
                'merchant_id' => $merchant->id,
                'user_id' => $user->id,
                'question' => $userPrompt,
                'answer' => $chatAnswer,
                'is_grounded' => $isLocalMatch, 
            ]);

            return response()->json([
                'status' => 'success',
                'answer' => $chatAnswer,
                'is_grounded' => $isLocalMatch,
                'timestamp' => now()->diffForHumans(),
            ]);

        } catch (\Exception $e) {
            Log::error("Chatbot Local Process Error: " . $e->getMessage(), ['merchant_id' => $merchant->id, 'user_id' => $user->id]);
            
            $errorMessage = "Maaf, terjadi masalah internal sistem MentorBot.";
            ChatbotLog::create([
                'merchant_id' => $merchant->id,
                'user_id' => $user->id,
                'question' => $userPrompt,
                'answer' => $errorMessage,
                'is_grounded' => false,
            ]);
            return response()->json([
                'status' => 'error', 
                'answer' => $errorMessage,
                'is_grounded' => false,
            ], 500);
        }
    }
}