<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\ChatbotLog;
use App\Models\Merchant;
use App\Services\ChatbotGroundingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class ChatbotController extends Controller
{
    protected ChatbotGroundingService $groundingService;

    public function __construct(ChatbotGroundingService $groundingService)
    {
        $this->groundingService = $groundingService;
    }

    /**
     * Tampilkan halaman chat.
     */
    public function show(Request $request, Merchant $merchant)
    {
        $user = Auth::guard('student')->user();
        abort_unless($user, 401);
        
        // Load recent chat history
        $history = ChatbotLog::where('merchant_id', $merchant->id)
            ->where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->take(20) // Load 20 logs for display
            ->get()->reverse();

        return view('student.app.chatbot', compact('merchant', 'history'));
    }

    /**
     * Proses permintaan chat ke Gemini API.
     */
    public function process(Request $request, Merchant $merchant)
    {
        $user = Auth::guard('student')->user();
        abort_unless($user, 401);

        $request->validate(['prompt' => 'required|string|max:500']);
        $userPrompt = $request->input('prompt');

        // 1. Kumpulkan Konteks Merchant
        $merchantContext = $this->groundingService->getGroundingContext($merchant);
        $systemPrompt = $this->groundingService->getSystemPrompt($merchantContext);
        
        $apiKey = config('gemini.api_key') ?? ""; // Assume API key is provided globally or set to empty string for runtime injection
        $apiUrl = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash-preview-09-2025:generateContent?key={$apiKey}";

        $payload = [
            'contents' => [
                ['role' => 'user', 'parts' => [['text' => $userPrompt]]]
            ],
            'tools' => [['google_search' => []]], // Enable Google Search grounding
            'systemInstruction' => [
                'parts' => [['text' => $systemPrompt]]
            ],
        ];

        try {
            $response = Http::post($apiUrl, $payload);
            $responseData = $response->json();
            
            $geminiText = $responseData['candidates'][0]['content']['parts'][0]['text'] ?? 'Maaf, saya tidak dapat memproses permintaan ini saat ini.';
            $isGrounded = !empty($responseData['candidates'][0]['groundingMetadata']['groundingAttributions']);

            // 2. Simpan Log
            ChatbotLog::create([
                'merchant_id' => $merchant->id,
                'user_id' => $user->id,
                'question' => $userPrompt,
                'answer' => $geminiText,
                'is_grounded' => $isGrounded,
            ]);

            return response()->json([
                'status' => 'success',
                'answer' => $geminiText,
                'is_grounded' => $isGrounded,
                'timestamp' => now()->diffForHumans(),
            ]);

        } catch (\Exception $e) {
            ChatbotLog::create([
                'merchant_id' => $merchant->id,
                'user_id' => $user->id,
                'question' => $userPrompt,
                'answer' => "Error: Gagal terhubung ke AI. (" . $e->getMessage() . ")",
                'is_grounded' => false,
            ]);
            return response()->json([
                'status' => 'error', 
                'answer' => 'Maaf, terjadi masalah koneksi dengan AI Assistant.',
                'is_grounded' => false,
            ], 500);
        }
    }
}