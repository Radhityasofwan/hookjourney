@php
    $currentUser = auth()->guard('student')->user();
    
    // Hitung sisa kuota (Limit 2)
    $myCommentsCount = \App\Models\LessonComment::where('lesson_id', $lesson->id)->where('user_id', $currentUser->id)->whereNull('parent_id')->count();
    $myRepliesCount = \App\Models\LessonComment::where('lesson_id', $lesson->id)->where('user_id', $currentUser->id)->whereNotNull('parent_id')->count();
    
    $canComment = $myCommentsCount < 2;
    $canReply = $myRepliesCount < 2;
@endphp

<div class="comments-section" style="margin-top: 3rem; padding-top: 2rem; border-top: 1px solid #e5e7eb;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 1.5rem;">
        <h3 style="font-size: 1.1rem; font-weight: 700; color: #111827; margin:0;">Diskusi Materi</h3>
        <div style="font-size: 0.8rem; color: #6b7280;">
            Kuota: 
            <span title="Pertanyaan Baru">{{ 2 - $myCommentsCount }} Pertanyaan</span> &bull; 
            <span title="Balasan">{{ 2 - $myRepliesCount }} Balasan</span>
        </div>
    </div>

    {{-- Form Input Utama --}}
    @if($canComment)
        <div style="display: flex; gap: 1rem; margin-bottom: 2rem;">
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
    @else
        <div style="background:#f3f4f6; padding:1rem; border-radius:0.5rem; text-align:center; margin-bottom:2rem; font-size:0.9rem; color:#6b7280;">
            Anda telah mencapai batas maksimum 2 pertanyaan pada materi ini.
        </div>
    @endif

    {{-- List Comments --}}
    <div id="commentsList" style="display: flex; flex-direction: column; gap: 1.5rem;">
        @foreach($lesson->comments as $comment)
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
                            {{-- Reply Trigger --}}
                            @if($canReply)
                                <button onclick="toggleReplyForm({{ $comment->id }})" style="background:none; border:none; color:#4f46e5; font-size:0.8rem; font-weight:600; cursor:pointer; padding:0;">Balas</button>
                            @endif

                            {{-- [NEW] Delete Trigger (Parent) --}}
                            @if($comment->user_id === $currentUser->id)
                                <button onclick="deleteComment({{ $comment->id }})" style="background:none; border:none; color:#ef4444; font-size:0.8rem; font-weight:600; cursor:pointer; padding:0;">Hapus</button>
                            @endif
                        </div>

                        {{-- Reply Form (Hidden by default) --}}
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
                        <div style="padding: 1rem; background: {{ $reply->is_pinned ? '#eff6ff' : '#f9fafb' }}; border-radius: 0.5rem; border: 1px solid {{ $reply->is_pinned ? '#bfdbfe' : '#f3f4f6' }};">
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
                                
                                {{-- [NEW] Delete Trigger (Reply) --}}
                                @if($reply->user_id === $currentUser->id)
                                    <button onclick="deleteComment({{ $reply->id }})" style="background:none; border:none; color:#9ca3af; font-size:1.2rem; cursor:pointer; line-height:1;" title="Hapus">&times;</button>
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
            <a id="modalWaLink" href="#" target="_blank" class="btn btn-primary" style="background:#25D366; border:none; width:100%; display:flex; justify-content:center; align-items:center; gap:0.5rem;">
                <svg style="width:20px; height:20px;" fill="currentColor" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.017-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
                Chat WhatsApp
            </a>
        </div>
    </div>
</div>

<script>
    // --- Post Parent Comment ---
    const btnPost = document.getElementById('btnPostComment');
    const input = document.getElementById('commentInput');
    const list = document.getElementById('commentsList');
    const postUrl = "{{ route('student.app.lesson.comment.store', ['merchant' => $merchant->slug, 'lesson' => $lesson->id]) }}";

    if(btnPost) {
        btnPost.addEventListener('click', async () => {
            const body = input.value.trim();
            if(!body) return;
            btnPost.disabled = true; btnPost.innerText = '...';

            try {
                const res = await fetch(postUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': "{{ csrf_token() }}", 'Accept': 'application/json' },
                    body: JSON.stringify({ body: body })
                });
                const json = await res.json();

                if(json.status === 'success') {
                    input.value = '';
                    window.location.reload(); // Reload untuk update kuota
                } else {
                    alert(json.message || 'Gagal mengirim.');
                }
            } catch(e) { alert('Terjadi kesalahan.'); } 
            finally { btnPost.disabled = false; btnPost.innerText = 'Kirim'; }
        });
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
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': "{{ csrf_token() }}", 'Accept': 'application/json' },
                body: JSON.stringify({ body: body })
            });
            const json = await res.json();

            if(json.status === 'success') {
                window.location.reload(); // Reload untuk update kuota & list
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

    // [NEW] Delete Logic
    async function deleteComment(id) {
        if(!confirm('Apakah Anda yakin ingin menghapus komentar ini? Kuota Anda akan dikembalikan.')) return;

        const url = "{{ route('student.app.lesson.comment.destroy', ['merchant' => $merchant->slug, 'comment' => ':ID']) }}".replace(':ID', id);

        try {
            const res = await fetch(url, {
                method: 'DELETE',
                headers: { 
                    'X-CSRF-TOKEN': "{{ csrf_token() }}", 
                    'Accept': 'application/json' 
                }
            });
            const json = await res.json();

            if(json.status === 'success') {
                window.location.reload(); // Reload untuk refresh kuota & UI
            } else {
                alert(json.message || 'Gagal menghapus.');
            }
        } catch(e) {
            alert('Terjadi kesalahan koneksi.');
        }
    }
</script>