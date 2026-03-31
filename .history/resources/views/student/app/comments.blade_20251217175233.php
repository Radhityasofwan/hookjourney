@php
    $currentUser = auth()->guard('student')->user();
    
    // Hitung sisa kuota (Limit 2)
    $myCommentsCount = \App\Models\LessonComment::where('lesson_id', $lesson->id)
        ->where('user_id', $currentUser->id)
        ->whereNull('parent_id')
        ->count();
        
    $myRepliesCount = \App\Models\LessonComment::where('lesson_id', $lesson->id)
        ->where('user_id', $currentUser->id)
        ->whereNotNull('parent_id')
        ->count();
    
    // Sisa Kuota
    $remainingQuestions = max(0, 2 - $myCommentsCount);
    $remainingReplies = max(0, 2 - $myRepliesCount);
@endphp

<div id="commentsSection" class="pt-2">
    {{-- Header Section --}}
    <div class="flex items-center justify-between mb-6 px-1">
        <h3 class="text-[16px] font-black text-slate-900 tracking-tight">Diskusi Materi</h3>
        <div class="flex items-center gap-2">
            <span class="px-2.5 py-1 rounded-full bg-indigo-50 border border-indigo-100 text-[10px] font-bold text-indigo-600 transition-all" id="quotaQuestionsBadge">
                <span id="quotaQuestionsText">{{ $remainingQuestions }}</span> Pertanyaan
            </span>
            <span class="px-2.5 py-1 rounded-full bg-slate-50 border border-slate-100 text-[10px] font-bold text-slate-500 transition-all" id="quotaRepliesBadge">
                <span id="quotaRepliesText">{{ $remainingReplies }}</span> Balasan
            </span>
        </div>
    </div>

    {{-- 1. MAIN INPUT FORM --}}
    <div id="mainCommentFormContainer" class="mb-8 relative group" style="{{ $remainingQuestions > 0 ? '' : 'display:none;' }}">
        {{-- Glow Effect on Focus --}}
        <div class="absolute -inset-2 bg-gradient-to-r from-indigo-500/10 to-purple-500/10 rounded-[28px] blur-lg opacity-0 group-focus-within:opacity-100 transition-opacity duration-500 pointer-events-none"></div>
        
        <div class="relative flex gap-3 items-start bg-slate-50 p-2 rounded-[24px] border border-slate-100 focus-within:bg-white focus-within:shadow-md focus-within:border-indigo-100 transition-all duration-300">
            <img src="{{ $currentUser->avatar_url ?: 'https://ui-avatars.com/api/?name='.urlencode($currentUser->name).'&background=random' }}" 
                 class="w-10 h-10 rounded-full object-cover border border-white shadow-sm shrink-0 mt-1">
            
            <div class="flex-1 min-w-0">
                <textarea id="commentInput" rows="1" placeholder="Tulis pertanyaanmu di sini..." 
                          class="w-full bg-transparent border-0 focus:ring-0 text-[14px] text-slate-700 placeholder:text-slate-400 resize-none py-3"
                          oninput="this.style.height = ''; this.style.height = this.scrollHeight + 'px'"></textarea>
                
                <div class="flex justify-end mt-1 mb-1 mr-1">
                    <button id="btnPostComment" class="p-2.5 rounded-full bg-[var(--theme)] text-white shadow-lg shadow-indigo-500/20 active:scale-90 transition-all hover:opacity-90">
                        <x-heroicon-s-paper-airplane class="w-5 h-5 -ml-0.5 mt-0.5 -rotate-45" />
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- LIMIT MESSAGE --}}
    <div id="mainCommentLimitMsg" class="mb-8 p-5 rounded-[24px] bg-slate-50 border border-dashed border-slate-200 text-center" style="{{ $remainingQuestions > 0 ? 'display:none;' : '' }}">
        <div class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-white border border-slate-100 mb-2 shadow-sm">
            <x-heroicon-s-lock-closed class="w-5 h-5 text-slate-400" />
        </div>
        <p class="text-[12px] font-bold text-slate-500">Kuota pertanyaan habis.</p>
    </div>

    {{-- COMMENTS LIST --}}
    <div id="commentsList" class="space-y-8">
        @foreach($lesson->comments as $comment)
            @php
                $isMe = $comment->user_id === $currentUser->id;
                $isInstructor = $comment->user->is_merchant ?? false; 
            @endphp
            <div class="comment-item relative group" id="comment-{{ $comment->id }}">
                {{-- Connector Line --}}
                @if($comment->replies->count() > 0)
                    <div class="absolute left-[19px] top-12 bottom-8 w-[2px] bg-slate-100 -z-10 rounded-full"></div>
                @endif

                <div class="flex gap-3">
                    {{-- Avatar --}}
                    <button onclick="showProfile('{{ $comment->user->name }}', '{{ $comment->user->email }}', '{{ $comment->user->whatsapp_number ?? '' }}', '{{ $comment->user->avatar_url }}')" 
                            class="shrink-0 relative mt-1 active:scale-95 transition-transform">
                        <img src="{{ $comment->user->avatar_url ?: 'https://ui-avatars.com/api/?name='.urlencode($comment->user->name).'&background=random' }}" 
                             class="w-10 h-10 rounded-full object-cover border-[3px] border-white shadow-md bg-slate-50">
                        @if($isInstructor)
                            <div class="absolute -bottom-1 -right-1 bg-slate-900 text-white p-[2px] rounded-full border-2 border-white shadow-sm" title="Instruktur">
                                <x-heroicon-s-check-badge class="w-3 h-3" />
                            </div>
                        @endif
                    </button>

                    <div class="flex-1 min-w-0">
                        {{-- Bubble --}}
                        <div class="bg-white rounded-[24px] rounded-tl-none p-4 border border-slate-100 shadow-[0_2px_15px_-5px_rgba(0,0,0,0.05)] relative group-hover:border-indigo-100 transition-colors">
                            <div class="flex justify-between items-start mb-1.5">
                                <div>
                                    <h4 class="text-[13px] font-bold text-slate-900 cursor-pointer hover:text-[var(--theme)] transition-colors inline-block"
                                        onclick="showProfile('{{ $comment->user->name }}', '{{ $comment->user->email }}', '{{ $comment->user->whatsapp_number ?? '' }}', '')">
                                        {{ $comment->user->name }}
                                    </h4>
                                    <span class="text-[10px] text-slate-400 font-medium ml-1.5">{{ $comment->created_at->diffForHumans() }}</span>
                                </div>
                                
                                {{-- Actions --}}
                                @if($isMe)
                                    <button onclick="deleteComment({{ $comment->id }}, 'parent')" class="p-1.5 rounded-full bg-slate-50 text-slate-400 hover:bg-rose-50 hover:text-rose-500 transition-colors -mr-2 -mt-2 opacity-0 group-hover:opacity-100">
                                        <x-heroicon-s-trash class="w-3.5 h-3.5" />
                                    </button>
                                @endif
                            </div>
                            
                            <p class="text-[13px] text-slate-700 leading-relaxed">{{ $comment->body }}</p>
                        </div>

                        {{-- Action Bar --}}
                        <div class="flex items-center gap-4 mt-2 ml-2">
                            <button onclick="toggleReplyForm({{ $comment->id }})" 
                                    class="reply-trigger flex items-center gap-1.5 px-3 py-1.5 rounded-full hover:bg-slate-100 text-[11px] font-bold text-slate-500 hover:text-[var(--theme)] transition-all active:scale-95"
                                    style="{{ $remainingReplies > 0 ? '' : 'display:none;' }}">
                                <x-heroicon-s-arrow-uturn-left class="w-3.5 h-3.5" />
                                <span>Balas</span>
                            </button>
                        </div>

                        {{-- Reply Form --}}
                        <div id="replyForm-{{ $comment->id }}" class="hidden mt-3 ml-1 relative animate-[fadeIn_0.2s_ease-out]">
                            <div class="flex gap-2 items-start">
                                <div class="w-8 h-8 rounded-full bg-slate-50 border border-slate-200 flex items-center justify-center shrink-0 mt-1">
                                    <x-heroicon-s-arrow-uturn-left class="w-3.5 h-3.5 text-slate-400" />
                                </div>
                                <div class="flex-1 bg-white rounded-[20px] p-1 border border-slate-200 focus-within:border-[var(--theme)] focus-within:ring-2 focus-within:ring-[var(--theme)]/10 transition-all duration-300">
                                    <textarea id="replyInput-{{ $comment->id }}" rows="1" placeholder="Tulis balasan..." 
                                              class="w-full bg-transparent border-0 focus:ring-0 text-[13px] px-3 py-2 min-h-[40px] resize-none"
                                              oninput="this.style.height = ''; this.style.height = this.scrollHeight + 'px'"></textarea>
                                    <div class="flex justify-end gap-2 px-1 pb-1">
                                        <button onclick="toggleReplyForm({{ $comment->id }})" class="px-3 py-1.5 rounded-full text-[10px] font-bold text-slate-400 hover:text-slate-600 hover:bg-slate-50 transition-colors">Batal</button>
                                        <button onclick="sendReply({{ $comment->id }})" class="px-3 py-1.5 rounded-full bg-[var(--theme)] text-white text-[10px] font-bold shadow-md active:scale-95 transition-transform hover:shadow-lg">Kirim</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Replies Container --}}
                        <div id="replies-{{ $comment->id }}" class="mt-4 space-y-4 pl-3">
                            @foreach($comment->replies as $reply)
                                @php $isReplyMe = $reply->user_id === $currentUser->id; @endphp
                                <div id="reply-{{ $reply->id }}" class="flex gap-3 relative group/reply">
                                    {{-- Sub Avatar --}}
                                    <div class="shrink-0 relative z-10 mt-1" onclick="showProfile('{{ $reply->user->name }}', '{{ $reply->user->email }}', '{{ $reply->user->whatsapp_number ?? '' }}', '{{ $reply->user->avatar_url }}')">
                                        <img src="{{ $reply->user->avatar_url ?: 'https://ui-avatars.com/api/?name='.urlencode($reply->user->name).'&background=random' }}" 
                                             class="w-8 h-8 rounded-full object-cover border-2 border-white shadow-sm bg-slate-50">
                                    </div>

                                    <div class="flex-1 min-w-0">
                                        <div class="bg-slate-50/80 rounded-[18px] rounded-tl-none p-3 border border-slate-100">
                                            <div class="flex justify-between items-start mb-1">
                                                <span class="text-[12px] font-bold {{ $reply->is_merchant_reply ? 'text-indigo-600' : 'text-slate-900' }}">
                                                    {{ $reply->user->name }}
                                                    @if($reply->is_merchant_reply)
                                                        <x-heroicon-s-check-badge class="w-3.5 h-3.5 inline-block ml-0.5 -mt-0.5" />
                                                    @endif
                                                </span>
                                                @if($isReplyMe)
                                                    <button onclick="deleteComment({{ $reply->id }}, 'reply')" class="text-slate-300 hover:text-rose-500 transition-colors -mr-1 -mt-1 p-1 opacity-0 group-hover/reply:opacity-100">
                                                        <x-heroicon-s-x-mark class="w-3.5 h-3.5" />
                                                    </button>
                                                @endif
                                            </div>
                                            <p class="text-[12px] text-slate-600 leading-relaxed">{{ $reply->body }}</p>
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
        @endforeach
    </div>
</div>

<script>
(function() {
    const postUrl = "{{ route('student.app.lesson.comment.store', ['merchant' => $merchant->slug, 'lesson' => $lesson->id]) }}";
    const csrfToken = "{{ csrf_token() }}";
    let remainingQuestions = {{ $remainingQuestions }};
    let remainingReplies = {{ $remainingReplies }};
    
    const userAvatar = "{{ $currentUser->avatar_url ?: 'https://ui-avatars.com/api/?name='.urlencode($currentUser->name).'&background=random' }}";
    const userName = "{{ $currentUser->name }}";

    // --- UTILS ---
    const getEl = (id) => document.getElementById(id);
    const createEl = (html) => {
        const div = document.createElement('div');
        div.innerHTML = html.trim();
        return div.firstElementChild;
    };

    // --- 1. POST COMMENT (Instant UI Update) ---
    const btnPost = getEl('btnPostComment');
    const input = getEl('commentInput');
    
    if(btnPost && input) {
        btnPost.onclick = async () => {
            const body = input.value.trim();
            if(!body) return;

            // UI Optimistic Update
            btnPost.disabled = true;
            btnPost.style.opacity = '0.5';
            
            try {
                const res = await fetch(postUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                    body: JSON.stringify({ body })
                });
                const json = await res.json();

                if(json.status === 'success') {
                    input.value = '';
                    input.style.height = 'auto'; // reset height
                    
                    // HTML Template untuk komentar baru
                    const newCommentHtml = `
                    <div class="comment-item relative group" id="comment-${json.comment_id}">
                        <div class="flex gap-3 animate-[fadeIn_0.4s_ease-out]">
                            <div class="shrink-0 relative mt-1">
                                <img src="${userAvatar}" class="w-10 h-10 rounded-full object-cover border-[3px] border-white shadow-md bg-slate-50">
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="bg-white rounded-[24px] rounded-tl-none p-4 border border-slate-100 shadow-[0_2px_15px_-5px_rgba(0,0,0,0.05)] relative">
                                    <div class="flex justify-between items-start mb-1.5">
                                        <div>
                                            <h4 class="text-[13px] font-bold text-slate-900">${userName}</h4>
                                            <span class="text-[10px] text-slate-400 font-medium ml-1.5">Baru saja</span>
                                        </div>
                                        <button onclick="deleteComment(${json.comment_id}, 'parent')" class="p-1.5 rounded-full bg-slate-50 text-slate-400 hover:text-rose-500 transition-colors -mr-2 -mt-2">
                                            <svg class="w-3.5 h-3.5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd" /></svg>
                                        </button>
                                    </div>
                                    <p class="text-[13px] text-slate-700 leading-relaxed">${body}</p>
                                </div>
                                <div class="mt-2 ml-2 text-[10px] text-slate-400 font-medium italic">Reload halaman untuk membalas</div>
                            </div>
                        </div>
                    </div>`;
                    
                    // Prepend to list
                    const list = getEl('commentsList');
                    list.insertBefore(createEl(newCommentHtml), list.firstChild);
                    
                    // Update Quota
                    updateQuota('parent', -1);
                    
                    // Smooth Scroll
                    getEl(`comment-${json.comment_id}`).scrollIntoView({ behavior: 'smooth', block: 'center' });

                } else {
                    window.__showToast?.(json.message || 'Gagal mengirim.', 'warn');
                }
            } catch(e) { 
                window.__showToast?.('Terjadi kesalahan koneksi.', 'warn'); 
            } finally { 
                btnPost.disabled = false;
                btnPost.style.opacity = '1';
            }
        };
    }

    // --- 2. DELETE COMMENT ---
    window.deleteComment = async (id, type) => {
        if(!confirm('Hapus komentar?')) return;
        
        const elId = type === 'parent' ? `comment-${id}` : `reply-${id}`;
        const el = getEl(elId);
        if(el) el.style.opacity = '0.5';

        const url = "{{ route('student.app.lesson.comment.destroy', ['merchant' => $merchant->slug, 'comment' => ':ID']) }}".replace(':ID', id);

        try {
            const res = await fetch(url, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' } });
            const json = await res.json();

            if(json.status === 'success') {
                if(el) {
                    el.style.transform = 'scale(0.9) translateY(-10px)';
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

    // --- 3. REPLY LOGIC ---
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
                        <div class="bg-slate-50/80 rounded-[18px] rounded-tl-none p-3 border border-slate-100">
                            <div class="flex justify-between items-start mb-1">
                                <span class="text-[12px] font-bold text-slate-900">${userName}</span>
                                <button onclick="deleteComment(${json.comment_id}, 'reply')" class="text-slate-400 hover:text-rose-500 -mr-1 -mt-1 p-1">
                                    <svg class="w-3.5 h-3.5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" /></svg>
                                </button>
                            </div>
                            <p class="text-[12px] text-slate-600 leading-relaxed">${body}</p>
                        </div>
                        <div class="mt-1.5 ml-2 text-[10px] text-slate-400 font-medium">Baru saja</div>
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

    // --- QUOTA MANAGER ---
    function updateQuota(type, change) {
        if (type === 'parent') {
            remainingQuestions += change;
            const qt = getEl('quotaQuestionsText');
            if(qt) qt.innerText = remainingQuestions;
            
            const form = getEl('mainCommentFormContainer');
            const msg = getEl('mainCommentLimitMsg');
            
            if (remainingQuestions > 0) {
                if(form) form.style.display = 'block';
                if(msg) msg.style.display = 'none';
            } else {
                if(form) form.style.display = 'none';
                if(msg) msg.style.display = 'block';
            }
        } else {
            remainingReplies += change;
            const rt = getEl('quotaRepliesText');
            if(rt) rt.innerText = remainingReplies;
            
            document.querySelectorAll('.reply-trigger').forEach(btn => {
                btn.style.display = (remainingReplies > 0) ? 'flex' : 'none';
            });
        }
    }

})();
</script>