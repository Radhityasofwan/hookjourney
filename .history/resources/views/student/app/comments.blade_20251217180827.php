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
    <div class="flex items-center justify-between mb-5 px-1">
        <h3 class="text-[15px] font-black text-slate-900 tracking-tight">Diskusi</h3>
        <div class="flex items-center gap-2">
            <span class="px-2.5 py-1 rounded-full bg-slate-50 border border-slate-200 text-[10px] font-bold text-slate-500 transition-all" id="quotaQuestionsBadge">
                <span id="quotaQuestionsText">{{ $remainingQuestions }}</span> Pertanyaan
            </span>
        </div>
    </div>

    {{-- 1. MAIN INPUT FORM (Clean & Natural) --}}
    <div id="mainCommentFormContainer" class="mb-8" style="{{ $remainingQuestions > 0 ? '' : 'display:none;' }}">
        <div class="flex gap-3 items-start">
            <img src="{{ $currentUser->avatar_url ?: 'https://ui-avatars.com/api/?name='.urlencode($currentUser->name).'&background=random' }}" 
                 class="w-9 h-9 rounded-full object-cover border border-slate-100 shadow-sm shrink-0 mt-1">
            
            <div class="flex-1 min-w-0 relative group">
                <div class="bg-slate-50 rounded-[20px] p-1 border border-slate-200 focus-within:bg-white focus-within:border-slate-300 focus-within:shadow-sm transition-all duration-200">
                    <textarea id="commentInput" rows="1" placeholder="Tulis pertanyaanmu..." 
                              class="w-full bg-transparent border-0 focus:ring-0 text-[14px] text-slate-800 placeholder:text-slate-400 resize-none px-4 py-2.5 leading-relaxed"
                              oninput="this.style.height = ''; this.style.height = this.scrollHeight + 'px'"></textarea>
                    
                    <div class="flex justify-end px-2 pb-1">
                        <button id="btnPostComment" class="p-1.5 rounded-full text-[var(--theme)] hover:bg-slate-100 active:scale-90 transition-all disabled:opacity-50">
                            <x-heroicon-s-paper-airplane class="w-5 h-5 -rotate-45" />
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- LIMIT MESSAGE --}}
    <div id="mainCommentLimitMsg" class="mb-8 p-4 rounded-[18px] bg-slate-50 border border-dashed border-slate-200 text-center mx-1" style="{{ $remainingQuestions > 0 ? 'display:none;' : '' }}">
        <p class="text-[12px] font-medium text-slate-500">Kuota pertanyaan habis untuk materi ini.</p>
    </div>

    {{-- COMMENTS LIST --}}
    <div id="commentsList" class="space-y-6">
        @foreach($lesson->comments as $comment)
            @php
                $isMe = $comment->user_id === $currentUser->id;
                $isInstructor = $comment->user->is_merchant ?? false; 
            @endphp
            <div class="comment-item relative group" id="comment-{{ $comment->id }}">
                {{-- Connector Line --}}
                @if($comment->replies->count() > 0)
                    <div class="absolute left-[18px] top-10 bottom-4 w-[1.5px] bg-slate-100 -z-10 rounded-full"></div>
                @endif

                <div class="flex gap-3">
                    {{-- Avatar --}}
                    <button onclick="showProfile('{{ $comment->user->name }}', '{{ $comment->user->email }}', '{{ $comment->user->whatsapp_number ?? '' }}', '{{ $comment->user->avatar_url }}')" 
                            class="shrink-0 relative active:scale-95 transition-transform">
                        <img src="{{ $comment->user->avatar_url ?: 'https://ui-avatars.com/api/?name='.urlencode($comment->user->name).'&background=random' }}" 
                             class="w-9 h-9 rounded-full object-cover border border-slate-100 shadow-sm bg-slate-50">
                        @if($isInstructor)
                            <div class="absolute -bottom-1 -right-1 bg-slate-800 text-white p-[2px] rounded-full border border-white" title="Instruktur">
                                <x-heroicon-s-check-badge class="w-3 h-3" />
                            </div>
                        @endif
                    </button>

                    <div class="flex-1 min-w-0">
                        {{-- Bubble Content --}}
                        <div class="relative">
                            <div class="flex justify-between items-baseline mb-0.5">
                                <h4 class="text-[13px] font-bold text-slate-900 cursor-pointer hover:underline decoration-slate-300 underline-offset-2"
                                    onclick="showProfile('{{ $comment->user->name }}', '{{ $comment->user->email }}', '{{ $comment->user->whatsapp_number ?? '' }}', '')">
                                    {{ $comment->user->name }}
                                </h4>
                                <span class="text-[10px] text-slate-400 font-medium">{{ $comment->created_at->diffForHumans() }}</span>
                            </div>
                            
                            <p class="text-[13px] text-slate-700 leading-6">{{ $comment->body }}</p>

                            {{-- Action Links --}}
                            <div class="flex items-center gap-4 mt-1.5">
                                <button onclick="toggleReplyForm({{ $comment->id }})" 
                                        class="reply-trigger text-[11px] font-semibold text-slate-500 hover:text-slate-800 transition-colors"
                                        style="{{ $remainingReplies > 0 ? '' : 'display:none;' }}">
                                    Balas
                                </button>
                                
                                @if($isMe)
                                    <button onclick="deleteComment({{ $comment->id }}, 'parent')" class="text-[11px] font-semibold text-slate-400 hover:text-rose-500 transition-colors">
                                        Hapus
                                    </button>
                                @endif
                            </div>
                        </div>

                        {{-- Reply Form --}}
                        <div id="replyForm-{{ $comment->id }}" class="hidden mt-3 relative animate-[fadeIn_0.15s_ease-out]">
                            <div class="flex gap-2 items-start">
                                <div class="w-7 h-7 rounded-full bg-slate-100 flex items-center justify-center shrink-0 mt-1 text-slate-400">
                                    <x-heroicon-s-arrow-uturn-left class="w-3.5 h-3.5" />
                                </div>
                                <div class="flex-1 bg-slate-50 rounded-[18px] p-1 border border-slate-200 focus-within:bg-white focus-within:border-slate-300 focus-within:shadow-sm transition-all duration-200">
                                    <textarea id="replyInput-{{ $comment->id }}" rows="1" placeholder="Balas komentar..." 
                                              class="w-full bg-transparent border-0 focus:ring-0 text-[13px] px-3 py-2 min-h-[38px] resize-none text-slate-700 placeholder:text-slate-400"
                                              oninput="this.style.height = ''; this.style.height = this.scrollHeight + 'px'"></textarea>
                                    <div class="flex justify-end gap-2 px-1 pb-1">
                                        <button onclick="toggleReplyForm({{ $comment->id }})" class="text-[10px] font-bold text-slate-400 hover:text-slate-600 px-2 py-1">Batal</button>
                                        <button onclick="sendReply({{ $comment->id }})" class="text-[10px] font-bold text-[var(--theme)] hover:text-slate-900 px-2 py-1">Kirim</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Replies --}}
                        <div id="replies-{{ $comment->id }}" class="mt-3 space-y-3">
                            @foreach($comment->replies as $reply)
                                @php $isReplyMe = $reply->user_id === $currentUser->id; @endphp
                                <div id="reply-{{ $reply->id }}" class="flex gap-2.5 relative group/reply">
                                    {{-- Sub Avatar --}}
                                    <div class="shrink-0 relative z-10" onclick="showProfile('{{ $reply->user->name }}', '{{ $reply->user->email }}', '{{ $reply->user->whatsapp_number ?? '' }}', '{{ $reply->user->avatar_url }}')">
                                        <img src="{{ $reply->user->avatar_url ?: 'https://ui-avatars.com/api/?name='.urlencode($reply->user->name).'&background=random' }}" 
                                             class="w-7 h-7 rounded-full object-cover border border-slate-100 shadow-sm bg-slate-50">
                                    </div>

                                    <div class="flex-1 min-w-0">
                                        <div class="flex justify-between items-baseline mb-0.5">
                                            <span class="text-[12px] font-bold {{ $reply->is_merchant_reply ? 'text-indigo-700' : 'text-slate-900' }}">
                                                {{ $reply->user->name }}
                                                @if($reply->is_merchant_reply)
                                                    <x-heroicon-s-check-badge class="w-3 h-3 inline-block ml-0.5 text-indigo-500" />
                                                @endif
                                            </span>
                                            <span class="text-[10px] text-slate-400">{{ $reply->created_at->diffForHumans() }}</span>
                                        </div>
                                        <p class="text-[12px] text-slate-600 leading-snug">{{ $reply->body }}</p>
                                        
                                        @if($isReplyMe)
                                            <button onclick="deleteComment({{ $reply->id }}, 'reply')" class="text-[10px] font-medium text-slate-400 hover:text-rose-500 mt-1 transition-colors">
                                                Hapus
                                            </button>
                                        @endif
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

{{-- PROFILE MODAL (Clean) --}}
<div id="profileModal" class="fixed inset-0 z-[100] hidden items-center justify-center p-4" aria-hidden="true">
    <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm transition-opacity duration-300 opacity-0" id="profileBackdrop"></div>
    
    <div class="relative w-full max-w-[280px] bg-white rounded-[24px] p-6 shadow-xl scale-95 opacity-0 transition-all duration-300" id="profileCard">
        <button onclick="closeProfile()" class="absolute right-4 top-4 text-slate-400 hover:text-slate-600 transition-colors">
            <x-heroicon-s-x-mark class="w-5 h-5" />
        </button>

        <div class="flex flex-col items-center text-center">
            <img id="modalAvatar" src="" class="w-16 h-16 rounded-full object-cover border-2 border-white shadow-md mb-3">
            <h4 id="modalName" class="text-[16px] font-bold text-slate-900 leading-tight"></h4>
            <p id="modalEmail" class="text-[11px] font-medium text-slate-500 mt-0.5"></p>

            <div id="modalWaSection" class="w-full mt-5 hidden">
                <a id="modalWaLink" href="#" target="_blank" class="flex items-center justify-center gap-2 w-full py-2.5 rounded-[14px] bg-[#25D366] text-white text-[12px] font-bold shadow-md active:scale-95 transition-all">
                    <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
                    Chat WhatsApp
                </a>
            </div>
        </div>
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

    // --- 1. POST COMMENT ---
    const btnPost = getEl('btnPostComment');
    const input = getEl('commentInput');
    
    if(btnPost && input) {
        btnPost.onclick = async () => {
            const body = input.value.trim();
            if(!body) return;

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
                    input.style.height = 'auto';
                    
                    const newCommentHtml = `
                    <div class="comment-item relative group" id="comment-${json.comment_id}">
                        <div class="flex gap-3 animate-[fadeIn_0.3s_ease-out]">
                            <div class="shrink-0 relative mt-1">
                                <img src="${userAvatar}" class="w-9 h-9 rounded-full object-cover border border-slate-100 shadow-sm bg-slate-50">
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="relative">
                                    <div class="flex justify-between items-baseline mb-0.5">
                                        <h4 class="text-[13px] font-bold text-slate-900">${userName}</h4>
                                        <span class="text-[10px] text-slate-400 font-medium">Baru saja</span>
                                    </div>
                                    <p class="text-[13px] text-slate-700 leading-6">${body}</p>
                                    <div class="flex items-center gap-4 mt-1.5">
                                        <span class="text-[10px] text-slate-400 italic">Reload untuk membalas</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>`;
                    
                    const list = getEl('commentsList');
                    list.insertBefore(createEl(newCommentHtml), list.firstChild);
                    updateQuota('parent', -1);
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
                    el.style.transform = 'scale(0.95)';
                    el.style.opacity = '0';
                    setTimeout(() => el.remove(), 200);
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
                <div id="reply-${json.comment_id}" class="flex gap-2.5 relative animate-[fadeIn_0.3s_ease-out]">
                    <div class="shrink-0 relative z-10">
                        <img src="${userAvatar}" class="w-7 h-7 rounded-full object-cover border border-slate-100 shadow-sm bg-slate-50">
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex justify-between items-baseline mb-0.5">
                            <span class="text-[12px] font-bold text-slate-900">${userName}</span>
                            <span class="text-[10px] text-slate-400">Baru saja</span>
                        </div>
                        <p class="text-[12px] text-slate-600 leading-snug">${body}</p>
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
                btn.style.display = (remainingReplies > 0) ? 'inline-block' : 'none';
            });
        }
    }

    // --- PROFILE MODAL ---
    const modal = getEl('profileModal');
    const backdrop = getEl('profileBackdrop');
    const card = getEl('profileCard');

    window.showProfile = (name, email, wa, avatar) => {
        getEl('modalName').innerText = name;
        getEl('modalEmail').innerText = email;
        getEl('modalAvatar').src = avatar || `https://ui-avatars.com/api/?name=${encodeURIComponent(name)}&background=random`;
        
        const waSec = getEl('modalWaSection');
        if(wa) {
            waSec.style.display = 'block';
            getEl('modalWaLink').href = `https://wa.me/${wa}`;
        } else {
            waSec.style.display = 'none';
        }

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        
        requestAnimationFrame(() => {
            backdrop.classList.remove('opacity-0');
            card.classList.remove('opacity-0', 'scale-95');
        });
    };

    window.closeProfile = () => {
        backdrop.classList.add('opacity-0');
        card.classList.add('opacity-0', 'scale-95');
        setTimeout(() => {
            modal.classList.remove('flex');
            modal.classList.add('hidden');
        }, 200);
    };
    
    if(backdrop) backdrop.onclick = closeProfile;

})();
</script>