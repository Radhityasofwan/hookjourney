@php
    // Pastikan variabel tersedia untuk mencegah error 'Undefined variable'
    $currentUser = auth()->guard('student')->user();
    $lesson = $lesson ?? null;
    $merchant = $merchant ?? null;

    if ($lesson && $currentUser) {
        // Hitung sisa kuota (Limit 2)
        $myCommentsCount = \App\Models\LessonComment::where('lesson_id', $lesson->id)
            ->where('user_id', $currentUser->id)
            ->whereNull('parent_id')
            ->count();
            
        $myRepliesCount = \App\Models\LessonComment::where('lesson_id', $lesson->id)
            ->where('user_id', $currentUser->id)
            ->whereNotNull('parent_id')
            ->count();
        
        $remainingQuestions = max(0, 2 - $myCommentsCount);
        $remainingReplies = max(0, 2 - $myRepliesCount);
    } else {
        $remainingQuestions = 0;
        $remainingReplies = 0;
    }
@endphp

<div id="commentsSection" class="p-4 sm:p-6 bg-white rounded-[32px]">
    {{-- Header Section --}}
    <div class="flex items-center justify-between mb-6">
        <h3 class="text-[16px] font-black text-slate-900 tracking-tight flex items-center gap-2">
            Diskusi Materi
            <span class="bg-slate-100 text-slate-500 text-[10px] px-2 py-0.5 rounded-full">{{ $lesson->comments->count() }}</span>
        </h3>
        <div class="flex items-center gap-2">
            <span class="px-2.5 py-1 rounded-full bg-indigo-50 border border-indigo-100 text-[10px] font-bold text-indigo-600 shadow-sm">
                <span id="quotaQuestionsText">{{ $remainingQuestions }}</span> Pertanyaan
            </span>
        </div>
    </div>

    {{-- 1. MAIN INPUT FORM --}}
    @if($remainingQuestions > 0)
    <div id="mainCommentFormContainer" class="mb-8 relative group">
        {{-- Focus Ring Animation --}}
        <div class="absolute -inset-1 bg-gradient-to-r from-indigo-500/20 to-purple-500/20 rounded-[26px] blur opacity-0 group-focus-within:opacity-100 transition-opacity duration-500 pointer-events-none"></div>
        
        <div class="relative flex gap-3 items-start bg-slate-50 p-2 rounded-[24px] border border-slate-200 focus-within:bg-white focus-within:border-indigo-200 transition-colors">
            <img src="{{ $currentUser->avatar_url ?: 'https://ui-avatars.com/api/?name='.urlencode($currentUser->name).'&background=random&color=fff' }}" 
                 class="w-10 h-10 rounded-full object-cover border border-white shadow-sm shrink-0 mt-1">
            
            <div class="flex-1 min-w-0">
                <textarea id="commentInput" rows="1" placeholder="Tulis pertanyaanmu..." 
                          class="w-full bg-transparent border-0 focus:ring-0 text-[14px] text-slate-800 placeholder:text-slate-400 resize-none py-3 min-h-[44px]"
                          oninput="this.style.height = ''; this.style.height = this.scrollHeight + 'px'"></textarea>
                
                <div class="flex justify-end mt-1 pr-1 pb-1">
                    <button id="btnPostComment" class="p-2.5 rounded-full bg-[var(--theme)] text-white shadow-lg shadow-indigo-500/20 active:scale-90 transition-all hover:opacity-90">
                        <x-heroicon-s-paper-airplane class="w-5 h-5 -ml-0.5 mt-0.5 -rotate-45" />
                    </button>
                </div>
            </div>
        </div>
    </div>
    @else
    <div id="mainCommentLimitMsg" class="mb-8 p-4 rounded-[20px] bg-slate-50 border border-dashed border-slate-200 text-center">
        <div class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-white border border-slate-200 mb-2 shadow-sm">
            <x-heroicon-s-lock-closed class="w-5 h-5 text-slate-400" />
        </div>
        <p class="text-[12px] font-bold text-slate-500">Kuota pertanyaan habis.</p>
    </div>
    @endif

    {{-- COMMENTS LIST --}}
    <div id="commentsList" class="space-y-8">
        @forelse($lesson->comments as $comment)
            @php
                $isMe = $comment->user_id === $currentUser->id;
                $isInstructor = $comment->user->is_merchant ?? false; 
            @endphp
            <div class="comment-item relative group" id="comment-{{ $comment->id }}">
                {{-- Connector Line --}}
                @if($comment->replies->count() > 0)
                    <div class="absolute left-[20px] top-12 bottom-6 w-[2px] bg-slate-100 -z-10 rounded-full"></div>
                @endif

                <div class="flex gap-4">
                    {{-- Avatar --}}
                    <button onclick="showProfile('{{ $comment->user->name }}', '{{ $comment->user->email }}', '{{ $comment->user->whatsapp_number ?? '' }}', '{{ $comment->user->avatar_url }}')" 
                            class="shrink-0 relative active:scale-95 transition-transform">
                        <img src="{{ $comment->user->avatar_url ?: 'https://ui-avatars.com/api/?name='.urlencode($comment->user->name).'&background=random&color=fff' }}" 
                             class="w-11 h-11 rounded-full object-cover border-[3px] border-white shadow-md bg-slate-100">
                        @if($isInstructor)
                            <div class="absolute -bottom-1 -right-1 bg-slate-900 text-white p-[3px] rounded-full border-2 border-white shadow-sm">
                                <x-heroicon-s-check-badge class="w-3 h-3" />
                            </div>
                        @endif
                    </button>

                    <div class="flex-1 min-w-0">
                        {{-- Bubble --}}
                        <div class="bg-white rounded-[22px] rounded-tl-none p-4 border border-slate-100 shadow-sm hover:shadow-md transition-shadow relative">
                            <div class="flex justify-between items-start mb-1.5">
                                <div class="flex flex-col">
                                    <h4 class="text-[13px] font-bold text-slate-900 cursor-pointer hover:text-[var(--theme)] transition-colors"
                                        onclick="showProfile('{{ $comment->user->name }}', '{{ $comment->user->email }}', '{{ $comment->user->whatsapp_number ?? '' }}', '')">
                                        {{ $comment->user->name }}
                                    </h4>
                                    <span class="text-[10px] text-slate-400 font-medium">{{ $comment->created_at->diffForHumans() }}</span>
                                </div>
                                
                                {{-- Actions --}}
                                @if($isMe)
                                    <button onclick="deleteComment({{ $comment->id }}, 'parent')" class="p-1.5 rounded-full text-slate-300 hover:text-rose-500 hover:bg-rose-50 transition-colors -mr-1 -mt-1">
                                        <x-heroicon-s-trash class="w-3.5 h-3.5" />
                                    </button>
                                @endif
                            </div>
                            
                            <p class="text-[14px] text-slate-700 leading-relaxed">{{ $comment->body }}</p>
                        </div>

                        {{-- Action Bar --}}
                        <div class="flex items-center gap-4 mt-2 ml-2">
                            <button onclick="toggleReplyForm({{ $comment->id }})" 
                                    class="reply-trigger flex items-center gap-1.5 px-3 py-1.5 rounded-full hover:bg-slate-50 text-[11px] font-bold text-slate-500 hover:text-[var(--theme)] transition-all active:scale-95"
                                    style="{{ $remainingReplies > 0 ? '' : 'display:none;' }}">
                                <x-heroicon-s-arrow-uturn-left class="w-3.5 h-3.5" />
                                <span>Balas</span>
                            </button>
                        </div>

                        {{-- Reply Form --}}
                        <div id="replyForm-{{ $comment->id }}" class="hidden mt-3 ml-1 relative animate-[fadeIn_0.2s_ease-out]">
                            <div class="flex gap-2 items-start">
                                <div class="w-8 h-8 rounded-full bg-slate-50 border border-slate-200 flex items-center justify-center shrink-0 mt-1 text-slate-400">
                                    <x-heroicon-s-arrow-uturn-left class="w-3.5 h-3.5" />
                                </div>
                                <div class="flex-1 bg-slate-50 rounded-[20px] p-2 border border-slate-200 focus-within:bg-white focus-within:border-indigo-200 focus-within:shadow-sm transition-all">
                                    <textarea id="replyInput-{{ $comment->id }}" rows="1" placeholder="Tulis balasan..." 
                                              class="w-full bg-transparent border-0 focus:ring-0 text-[13px] px-3 py-2 min-h-[40px] resize-none"
                                              oninput="this.style.height = ''; this.style.height = this.scrollHeight + 'px'"></textarea>
                                    <div class="flex justify-end mt-1 gap-2 px-1 pb-1">
                                        <button onclick="toggleReplyForm({{ $comment->id }})" class="px-3 py-1.5 rounded-full text-[11px] font-bold text-slate-400 hover:text-slate-600 transition-colors">Batal</button>
                                        <button onclick="sendReply({{ $comment->id }})" class="px-4 py-1.5 rounded-full bg-[var(--theme)] text-white text-[11px] font-bold shadow-md active:scale-95 transition-transform">Kirim</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Replies --}}
                        <div id="replies-{{ $comment->id }}" class="mt-4 space-y-4 pl-3">
                            @foreach($comment->replies as $reply)
                                @php $isReplyMe = $reply->user_id === $currentUser->id; @endphp
                                <div id="reply-{{ $reply->id }}" class="flex gap-3 relative group/reply">
                                    <div class="shrink-0 relative z-10 mt-1" onclick="showProfile('{{ $reply->user->name }}', '{{ $reply->user->email }}', '{{ $reply->user->whatsapp_number ?? '' }}', '{{ $reply->user->avatar_url }}')">
                                        <img src="{{ $reply->user->avatar_url ?: 'https://ui-avatars.com/api/?name='.urlencode($reply->user->name).'&background=random&color=fff' }}" 
                                             class="w-8 h-8 rounded-full object-cover border-2 border-white shadow-sm bg-slate-50">
                                    </div>

                                    <div class="flex-1 min-w-0">
                                        <div class="bg-slate-50 rounded-[18px] rounded-tl-none p-3 border border-slate-100">
                                            <div class="flex justify-between items-start mb-1">
                                                <span class="text-[12px] font-bold {{ $reply->is_merchant_reply ? 'text-indigo-600' : 'text-slate-800' }}">
                                                    {{ $reply->user->name }}
                                                    @if($reply->is_merchant_reply)
                                                        <x-heroicon-s-check-badge class="w-3.5 h-3.5 inline-block ml-0.5 -mt-0.5" />
                                                    @endif
                                                </span>
                                                @if($isReplyMe)
                                                    <button onclick="deleteComment({{ $reply->id }}, 'reply')" class="text-slate-300 hover:text-rose-500 transition-colors p-1 -mt-1 -mr-1">
                                                        <x-heroicon-s-x-mark class="w-3.5 h-3.5" />
                                                    </button>
                                                @endif
                                            </div>
                                            <p class="text-[13px] text-slate-600 leading-relaxed">{{ $reply->body }}</p>
                                        </div>
                                        <div class="mt-1 ml-2 text-[10px] text-slate-400 font-medium">
                                            {{ $reply->created_at->diffForHumans() }}
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="text-center py-10 opacity-60">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-slate-50 border border-slate-100 mb-3 rotate-3">
                    <x-heroicon-s-chat-bubble-left-right class="w-8 h-8 text-slate-300" />
                </div>
                <p class="text-[13px] font-bold text-slate-400">Belum ada diskusi.</p>
                <p class="text-[11px] text-slate-300">Jadilah yang pertama bertanya!</p>
            </div>
        @endforelse
    </div>
</div>

<script>
(function() {
    // Pastikan ID unik dan data tersedia
    const lessonId = "{{ $lesson->id ?? 0 }}";
    if(lessonId == "0") return;

    const postUrl = "{{ route('student.app.lesson.comment.store', ['merchant' => $merchant->slug, 'lesson' => $lesson->id]) }}";
    const csrfToken = "{{ csrf_token() }}";
    
    // State lokal untuk update UI instan
    let remainingQuestions = {{ $remainingQuestions }};
    let remainingReplies = {{ $remainingReplies }};
    
    const userAvatar = "{{ $currentUser->avatar_url ?: 'https://ui-avatars.com/api/?name='.urlencode($currentUser->name).'&background=random&color=fff' }}";
    const userName = "{{ $currentUser->name }}";

    // Helper Selectors
    const getEl = (id) => document.getElementById(id);
    
    // Helper untuk membuat elemen HTML dari string
    const createEl = (html) => {
        const t = document.createElement('template');
        t.innerHTML = html.trim();
        return t.content.firstElementChild;
    };

    // Fungsi inisialisasi yang aman dijalankan berulang kali
    function initComments() {
        const btnPost = getEl('btnPostComment');
        const input = getEl('commentInput');
        
        // 1. POST COMMENT
        if(btnPost) {
            // Hapus listener lama jika ada (untuk mencegah double submit saat navigasi balik)
            const newBtn = btnPost.cloneNode(true);
            btnPost.parentNode.replaceChild(newBtn, btnPost);
            
            newBtn.onclick = async () => {
                const body = input.value.trim();
                if(!body) return;

                newBtn.disabled = true;
                newBtn.style.opacity = '0.5';
                
                try {
                    const res = await fetch(postUrl, {
                        method: 'POST',
                        headers: { 
                            'Content-Type': 'application/json', 
                            'X-CSRF-TOKEN': csrfToken, 
                            'Accept': 'application/json' 
                        },
                        body: JSON.stringify({ body })
                    });
                    const json = await res.json();

                    if(json.status === 'success') {
                        input.value = '';
                        input.style.height = 'auto';
                        
                        // Construct HTML Baru
                        const newCommentHtml = `
                        <div class="comment-item relative group animate-[fadeIn_0.5s_ease-out]" id="comment-${json.comment_id}">
                            <div class="flex gap-4">
                                <div class="shrink-0 relative">
                                    <img src="${userAvatar}" class="w-11 h-11 rounded-full object-cover border-[3px] border-white shadow-md bg-slate-100">
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="bg-white rounded-[22px] rounded-tl-none p-4 border border-slate-100 shadow-sm">
                                        <div class="flex justify-between items-start mb-1.5">
                                            <div>
                                                <h4 class="text-[13px] font-bold text-slate-900">${userName}</h4>
                                                <span class="text-[10px] text-slate-400 font-medium">Baru saja</span>
                                            </div>
                                            <button onclick="deleteComment(${json.comment_id}, 'parent')" class="p-1.5 rounded-full text-slate-300 hover:text-rose-500">
                                                <x-heroicon-s-trash class="w-3.5 h-3.5" />
                                            </button>
                                        </div>
                                        <p class="text-[14px] text-slate-700 leading-relaxed">${body}</p>
                                    </div>
                                    <div class="mt-2 ml-2 text-[10px] text-slate-400 font-medium italic">Reload untuk membalas</div>
                                </div>
                            </div>
                        </div>`;
                        
                        const list = getEl('commentsList');
                        // Hapus empty state jika ada
                        if(list.children.length === 1 && list.firstElementChild.classList.contains('text-center')) {
                            list.innerHTML = '';
                        }
                        list.insertBefore(createEl(newCommentHtml), list.firstChild);
                        
                        updateQuota('parent', -1);
                        
                        // Scroll sedikit
                        getEl(`comment-${json.comment_id}`).scrollIntoView({ behavior: 'smooth', block: 'center' });

                    } else {
                        window.__showToast?.(json.message || 'Gagal mengirim.', 'warn');
                    }
                } catch(e) { 
                    window.__showToast?.('Koneksi bermasalah.', 'warn'); 
                } finally { 
                    newBtn.disabled = false;
                    newBtn.style.opacity = '1';
                }
            };
        }
    }

    // --- GLOBAL FUNCTIONS (Attached to window for inline onclick access) ---
    
    window.deleteComment = async (id, type) => {
        if(!confirm('Hapus komentar ini?')) return;
        
        const elId = type === 'parent' ? `comment-${id}` : `reply-${id}`;
        const el = getEl(elId);
        if(el) el.style.opacity = '0.5';

        const url = "{{ route('student.app.lesson.comment.destroy', ['merchant' => $merchant->slug, 'comment' => ':ID']) }}".replace(':ID', id);

        try {
            const res = await fetch(url, { 
                method: 'DELETE', 
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' } 
            });
            const json = await res.json();

            if(json.status === 'success') {
                if(el) {
                    el.style.transform = 'scale(0.95)';
                    el.style.opacity = '0';
                    setTimeout(() => el.remove(), 300);
                }
                updateQuota(type, 1);
                window.__showToast?.('Komentar dihapus.', 'ok');
            } else {
                if(el) el.style.opacity = '1';
                window.__showToast?.('Gagal menghapus.', 'warn');
            }
        } catch(e) {
            if(el) el.style.opacity = '1';
            window.__showToast?.('Gagal terhubung.', 'warn');
        }
    };

    window.toggleReplyForm = (id) => {
        const f = getEl(`replyForm-${id}`);
        if(f) f.classList.toggle('hidden');
    };

    window.sendReply = async (parentId) => {
        const inp = getEl(`replyInput-${parentId}`);
        const body = inp.value.trim();
        if(!body) return;

        const replyUrl = "{{ route('student.app.lesson.comment.reply', ['merchant' => $merchant->slug, 'lesson' => $lesson->id, 'parent' => ':ID']) }}".replace(':ID', parentId);

        try {
            const res = await fetch(replyUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                body: JSON.stringify({ body })
            });
            const json = await res.json();

            if(json.status === 'success') {
                inp.value = '';
                toggleReplyForm(parentId);

                const newReplyHtml = `
                <div id="reply-${json.comment_id}" class="flex gap-3 relative animate-[fadeIn_0.4s_ease-out]">
                    <div class="shrink-0 relative z-10 mt-1">
                        <img src="${userAvatar}" class="w-8 h-8 rounded-full object-cover border-2 border-white shadow-sm bg-slate-50">
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="bg-slate-50 rounded-[18px] rounded-tl-none p-3 border border-slate-100">
                            <div class="flex justify-between items-start mb-1">
                                <span class="text-[12px] font-bold text-slate-900">${userName}</span>
                                <button onclick="deleteComment(${json.comment_id}, 'reply')" class="text-rose-500 -mr-1 -mt-1 p-1">
                                    <x-heroicon-s-x-mark class="w-3.5 h-3.5" />
                                </button>
                            </div>
                            <p class="text-[13px] text-slate-600 leading-relaxed">${body}</p>
                        </div>
                        <div class="mt-1 ml-2 text-[10px] text-slate-400 font-medium">Baru saja</div>
                    </div>
                </div>`;

                const container = getEl(`replies-${parentId}`);
                container.appendChild(createEl(newReplyHtml));
                updateQuota('reply', -1);

            } else {
                window.__showToast?.(json.message || 'Gagal membalas.', 'warn');
            }
        } catch(e) { window.__showToast?.('Error.', 'warn'); }
    };

    function updateQuota(type, change) {
        if (type === 'parent') {
            remainingQuestions += change;
            const qText = getEl('quotaQuestionsText');
            if(qText) qText.innerText = remainingQuestions;
            
            // Toggle Main Form visibility logic could be added here if needed
        } else {
            remainingReplies += change;
            // Update reply badges/logic if needed
        }
    }

    // --- Init & Re-init on Navigation ---
    initComments();
    
    // Livewire v3 Navigation Listener
    document.addEventListener('livewire:navigated', () => {
        initComments();
    });

})();
</script>