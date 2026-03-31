@php
    $currentUser = auth()->guard('student')->user();
    
    // Hitung sisa kuota (Limit 2)
    $myCommentsCount = \App\Models\LessonComment::where('lesson_id', $lesson->id)->where('user_id', $currentUser->id)->whereNull('parent_id')->count();
    $myRepliesCount = \App\Models\LessonComment::where('lesson_id', $lesson->id)->where('user_id', $currentUser->id)->whereNotNull('parent_id')->count();
    
    // Sisa Kuota
    $remainingQuestions = max(0, 2 - $myCommentsCount);
    $remainingReplies = max(0, 2 - $myRepliesCount);
@endphp

<div class="comments-section" style="margin-top: 3rem; padding-top: 2rem; border-top: 1px solid #e5e7eb;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 1.5rem;">
        <h3 style="font-size: 1.1rem; font-weight: 700; color: #111827; margin:0;">Diskusi Materi</h3>
        <div style="font-size: 0.8rem; color: #6b7280;">
            Kuota: 
            {{-- Tambahkan ID untuk update via JS --}}
            <span id="quotaQuestionsText" title="Pertanyaan Baru">{{ $remainingQuestions }} Pertanyaan</span> &bull; 
            <span id="quotaRepliesText" title="Balasan">{{ $remainingReplies }} Balasan</span>
        </div>
    </div>

    {{-- 
        [OPTIMISASI UI] 
        Render kedua elemen (Form & Pesan Limit) tapi atur visibilitas via CSS.
        Ini memungkinkan JS untuk switch tampilan tanpa reload halaman.
    --}}
    
    {{-- 1. Form Input Utama --}}
    <div id="mainCommentForm" style="display: flex; gap: 1rem; margin-bottom: 2rem; {{ $remainingQuestions > 0 ? '' : 'display:none;' }}">
        <img src="{{ $currentUser->avatar_url ?: 'https://ui-avatars.com/api/?name='.urlencode($currentUser->name).'&background=random' }}" 
                style="width: 40px; height: 40px; border-radius: 50%;">
        <div style="flex: 1;">
            <textarea id="commentInput" rows="2" placeholder="Tulis pertanyaan..." 
                        style="width: 100%; padding: 0.75rem; border: 1px solid #d1d5db; border-radius: 0.5rem; font-size: 0.95rem; font-family: inherit; resize: vertical;"></textarea>
            <div style="text-align: right; margin-top: 0.5rem;">
                <button id="btnPostComment" class="btn btn-primary" style="padding: 0.5rem 1.2rem; font-size: 0.85rem;">Kirim</button>
            </div>
        </div>
    </div>

    {{-- 2. Pesan Limit Tercapai --}}
    <div id="mainCommentLimitMsg" style="background:#f3f4f6; padding:1rem; border-radius:0.5rem; text-align:center; margin-bottom:2rem; font-size:0.9rem; color:#6b7280; {{ $remainingQuestions > 0 ? 'display:none;' : '' }}">
        Anda telah mencapai batas maksimum 2 pertanyaan pada materi ini.
    </div>

    {{-- List Comments --}}
    <div id="commentsList" style="display: flex; flex-direction: column; gap: 1.5rem;">
        @foreach($lesson->comments as $comment)
            {{-- Parent ID Container --}}
            <div class="comment-item" id="comment-{{ $comment->id }}">
                {{-- Parent Comment --}}
                <div style="display: flex; gap: 1rem;">
                    <div style="cursor: pointer;" onclick="showProfile('{{ $comment->user->name }}', '{{ $comment->user->email }}', '{{ $comment->user->show_whatsapp ? $comment->user->whatsapp_number : '' }}', '{{ $comment->user->avatar_url }}')">
                        <img src="{{ $comment->user->avatar_url ?: 'https://ui-avatars.com/api/?name='.urlencode($comment->user->name ?? 'User').'&background=random' }}" 
                             style="width: 40px; height: 40px; border-radius: 50%;">
                    </div>
                    <div style="flex: 1;">
                        <div style="margin-bottom: 0.25rem;">
                            <span style="font-weight: 600; color: #111827; font-size: 0.95rem; cursor: pointer;" onclick="showProfile('{{ $comment->user->name }}', '{{ $comment->user->email }}', '{{ $comment->user->show_whatsapp ? $comment->user->whatsapp_number : '' }}', '')">{{ $comment->user->name ?? 'Siswa' }}</span>
                            <span style="color: #6b7280; font-size: 0.8rem; margin-left: 0.5rem;">{{ $comment->created_at->diffForHumans() }}</span>
                        </div>
                        <div style="color: #374151; font-size: 0.95rem; line-height: 1.5;">{{ $comment->body }}</div>
                        
                        <div style="display:flex; gap:1rem; margin-top:0.5rem;">
                            {{-- Reply Trigger (Class .reply-trigger untuk kontrol JS massal) --}}
                            <button onclick="toggleReplyForm({{ $comment->id }})" class="reply-trigger" 
                                    style="background:none; border:none; color:#4f46e5; font-size:0.8rem; font-weight:600; cursor:pointer; padding:0; {{ $remainingReplies > 0 ? '' : 'display:none;' }}">
                                Balas
                            </button>

                            {{-- Delete Trigger (Parent) --}}
                            @if($comment->user_id === $currentUser->id)
                                <button onclick="deleteComment({{ $comment->id }}, 'parent')" style="background:none; border:none; color:#ef4444; font-size:0.8rem; font-weight:600; cursor:pointer; padding:0;">Hapus</button>
                            @endif
                        </div>

                        {{-- Reply Form --}}
                        <div id="replyForm-{{ $comment->id }}" style="display:none; margin-top:1rem;">
                            <textarea id="replyInput-{{ $comment->id }}" rows="2" placeholder="Tulis balasan..." style="width: 100%; padding: 0.5rem; border: 1px solid #d1d5db; border-radius: 0.5rem; font-size: 0.9rem;"></textarea>
                            <div style="text-align: right; margin-top: 0.5rem;">
                                <button onclick="sendReply({{ $comment->id }})" class="btn btn-primary" style="padding: 0.4rem 1rem; font-size: 0.8rem;">Kirim Balasan</button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Replies List --}}
                <div id="replies-{{ $comment->id }}" style="margin-top: 0.75rem; margin-left: 3.5rem; display:flex; flex-direction:column; gap:0.75rem;">
                    @foreach($comment->replies as $reply)
                        {{-- Reply ID Container --}}
                        <div id="reply-{{ $reply->id }}" style="padding: 1rem; background: {{ $reply->is_pinned ? '#eff6ff' : '#f9fafb' }}; border-radius: 0.5rem; border: 1px solid {{ $reply->is_pinned ? '#bfdbfe' : '#f3f4f6' }}; transition: opacity 0.3s ease;">
                            <div style="display: flex; justify-content: space-between; align-items: start;">
                                <div style="display: flex; gap: 0.75rem; align-items: center; margin-bottom: 0.5rem;">
                                    @if($reply->is_merchant_reply)
                                        <span style="background: #111827; color: #fff; font-size: 0.7rem; padding: 2px 6px; border-radius: 4px; font-weight: 600;">INSTRUKTUR</span>
                                        <span style="font-weight: 600; color: #111827; font-size: 0.9rem;">{{ $merchant->name }}</span>
                                    @else
                                        <div onclick="showProfile('{{ $reply->user->name }}', '{{ $reply->user->email }}', '{{ $reply->user->show_whatsapp ? $reply->user->whatsapp_number : '' }}', '')" style="cursor: pointer; display: flex; align-items: center; gap: 0.5rem;">
                                            <img src="{{ $reply->user->avatar_url ?: 'https://ui-avatars.com/api/?name='.urlencode($reply->user->name).'&background=random' }}" style="width: 20px; height: 20px; border-radius: 50%;">
                                            <span style="font-weight: 600; color: #111827; font-size: 0.9rem;">{{ $reply->user->name }}</span>
                                        </div>
                                    @endif
                                    <span style="color: #6b7280; font-size: 0.75rem;">{{ $reply->created_at->diffForHumans() }}</span>
                                </div>
                                
                                {{-- Delete Trigger (Reply) --}}
                                @if($reply->user_id === $currentUser->id)
                                    <button onclick="deleteComment({{ $reply->id }}, 'reply')" style="background:none; border:none; color:#9ca3af; font-size:1.2rem; cursor:pointer; line-height:1;" title="Hapus">&times;</button>
                                @endif
                            </div>
                            <div style="color: #374151; font-size: 0.9rem;">{{ $reply->body }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</div>

{{-- PROFILE MODAL --}}
<div id="profileModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:100; align-items:center; justify-content:center;">
    <div style="background:white; width:90%; max-width:350px; padding:2rem; border-radius:1rem; text-align:center; position:relative;">
        <button onclick="closeProfile()" style="position:absolute; top:1rem; right:1rem; border:none; background:none; font-size:1.5rem; cursor:pointer;">&times;</button>
        <img id="modalAvatar" src="" style="width:80px; height:80px; border-radius:50%; margin-bottom:1rem; object-fit:cover;">
        <h4 id="modalName" style="margin:0; font-size:1.2rem; font-weight:700; color:#111827;"></h4>
        <p id="modalEmail" style="color:#6b7280; font-size:0.9rem; margin-top:0.25rem;"></p>
        <div id="modalWaSection" style="margin-top:1.5rem; display:none;">
            <a id="modalWaLink" href="#" target="_blank" class="btn btn-primary" style="background:#25D366; border:none; width:100%; display:flex; justify-content:center; align-items:center; gap:0.5rem;">Chat WhatsApp</a>
        </div>
    </div>
</div>

<script>
    // --- VARIABLES ---
    const btnPost = document.getElementById('btnPostComment');
    const input = document.getElementById('commentInput');
    const list = document.getElementById('commentsList');
    const postUrl = "{{ route('student.app.lesson.comment.store', ['merchant' => $merchant->slug, 'lesson' => $lesson->id]) }}";
    const csrfToken = "{{ csrf_token() }}";

    // --- State Kuota (Client Side Tracking) ---
    // Diinisialisasi dari PHP
    let remainingQuestions = {{ $remainingQuestions }};
    let remainingReplies = {{ $remainingReplies }};

    // --- 1. KIRIM KOMENTAR ---
    if(btnPost) {
        btnPost.addEventListener('click', async () => {
            const body = input.value.trim();
            if(!body) return;
            
            // UI Loading
            btnPost.disabled = true; 
            btnPost.innerText = 'Mengirim...';

            try {
                const res = await fetch(postUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                    body: JSON.stringify({ body: body })
                });
                const json = await res.json();

                if(json.status === 'success') {
                    // Reset Input
                    input.value = '';
                    
                    // Update Kuota Lokal & UI (Kurangi)
                    updateQuota('parent', -1); 
                    
                    // Reload Halaman untuk memastikan data bersih dan urutan benar
                    // (Atau bisa appendChild manual jika ingin ultra-fast tanpa reload sama sekali)
                    window.location.reload(); 
                } else {
                    alert(json.message || 'Gagal mengirim.');
                }
            } catch(e) { alert('Terjadi kesalahan.'); } 
            finally { btnPost.disabled = false; btnPost.innerText = 'Kirim'; }
        });
    }

    // --- 2. HAPUS KOMENTAR (NGEBUT / NO RELOAD) ---
    async function deleteComment(id, type) {
        if(!confirm('Hapus komentar ini? Kuota akan dikembalikan.')) return;

        // Ambil elemen DOM
        const elId = type === 'parent' ? `comment-${id}` : `reply-${id}`;
        const el = document.getElementById(elId);

        // API Endpoint
        const url = "{{ route('student.app.lesson.comment.destroy', ['merchant' => $merchant->slug, 'comment' => ':ID']) }}".replace(':ID', id);

        try {
            const res = await fetch(url, {
                method: 'DELETE',
                headers: { 
                    'X-CSRF-TOKEN': csrfToken, 
                    'Accept': 'application/json' 
                }
            });
            const json = await res.json();

            if(json.status === 'success') {
                // A. Hapus Element secara Visual (Animasi Fade Out)
                if(el) {
                    el.style.transition = 'all 0.3s ease';
                    el.style.opacity = '0';
                    el.style.transform = 'scale(0.95)';
                    setTimeout(() => el.remove(), 300);
                }

                // B. Kembalikan Kuota secara Visual
                updateQuota(type, 1); // +1 Kuota
            } else {
                alert(json.message || 'Gagal menghapus.');
            }
        } catch(e) {
            console.error(e);
            alert('Gagal terhubung ke server.');
        }
    }

    // --- Helper: Update Kuota UI ---
    function updateQuota(type, change) {
        if (type === 'parent') {
            remainingQuestions += change;
            // Update Text
            document.getElementById('quotaQuestionsText').innerText = remainingQuestions + ' Pertanyaan';
            
            // Toggle Form Input Visibility
            const form = document.getElementById('mainCommentForm');
            const msg = document.getElementById('mainCommentLimitMsg');
            
            if (remainingQuestions > 0) {
                form.style.display = 'flex';
                msg.style.display = 'none';
            } else {
                form.style.display = 'none';
                msg.style.display = 'block';
            }
        } else {
            remainingReplies += change;
            document.getElementById('quotaRepliesText').innerText = remainingReplies + ' Balasan';
            
            // Toggle Semua Tombol Reply
            const triggers = document.querySelectorAll('.reply-trigger');
            triggers.forEach(btn => {
                btn.style.display = (remainingReplies > 0) ? 'inline-block' : 'none';
            });
        }
    }

    // --- Reply Logic ---
    function toggleReplyForm(id) {
        const form = document.getElementById(`replyForm-${id}`);
        form.style.display = form.style.display === 'none' ? 'block' : 'none';
    }

    async function sendReply(parentId) {
        const input = document.getElementById(`replyInput-${parentId}`);
        const body = input.value.trim();
        if(!body) return;

        const replyUrl = "{{ route('student.app.lesson.comment.reply', ['merchant' => $merchant->slug, 'lesson' => $lesson->id, 'parent' => ':ID']) }}".replace(':ID', parentId);

        try {
            const res = await fetch(replyUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                body: JSON.stringify({ body: body })
            });
            const json = await res.json();

            if(json.status === 'success') {
                window.location.reload(); 
            } else {
                alert(json.message || 'Gagal membalas.');
            }
        } catch(e) { alert('Terjadi kesalahan.'); }
    }

    // --- Profile Modal Logic ---
    function showProfile(name, email, wa, avatar) {
        const modal = document.getElementById('profileModal');
        document.getElementById('modalName').innerText = name;
        document.getElementById('modalEmail').innerText = email;
        document.getElementById('modalAvatar').src = avatar || `https://ui-avatars.com/api/?name=${encodeURIComponent(name)}&background=random`;
        
        const waSection = document.getElementById('modalWaSection');
        if (wa) {
            waSection.style.display = 'block';
            document.getElementById('modalWaLink').href = `https://wa.me/${wa}`;
        } else {
            waSection.style.display = 'none';
        }
        
        modal.style.display = 'flex';
    }

    function closeProfile() {
        document.getElementById('profileModal').style.display = 'none';
    }
</script>