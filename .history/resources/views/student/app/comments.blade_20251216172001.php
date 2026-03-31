<div class="comments-section" style="margin-top: 3rem; padding-top: 2rem; border-top: 1px solid #e5e7eb;">
    <h3 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 1.5rem; color: #111827;">Diskusi Materi</h3>

    {{-- Form Input --}}
    <div style="display: flex; gap: 1rem; margin-bottom: 2rem;">
        <img src="https://ui-avatars.com/api/?name={{ urlencode(auth()->guard('student')->user()->name) }}&background=random" 
             style="width: 40px; height: 40px; border-radius: 50%;">
        <div style="flex: 1;">
            <textarea id="commentInput" rows="2" placeholder="Tulis pertanyaan atau diskusi..." 
                      style="width: 100%; padding: 0.75rem; border: 1px solid #d1d5db; border-radius: 0.5rem; font-size: 0.95rem; font-family: inherit; resize: vertical;"></textarea>
            <div style="text-align: right; margin-top: 0.5rem;">
                <button id="btnPostComment" class="btn btn-primary" style="padding: 0.5rem 1.2rem; font-size: 0.85rem;">Kirim</button>
            </div>
        </div>
    </div>

    {{-- List Comments --}}
    <div id="commentsList" style="display: flex; flex-direction: column; gap: 1.5rem;">
        @foreach($lesson->comments as $comment)
            <div class="comment-item">
                {{-- Parent Comment --}}
                <div style="display: flex; gap: 1rem;">
                    <img src="https://ui-avatars.com/api/?name={{ urlencode($comment->user->name ?? 'User') }}&background=random" 
                         style="width: 40px; height: 40px; border-radius: 50%;">
                    <div style="flex: 1;">
                        <div style="margin-bottom: 0.25rem;">
                            <span style="font-weight: 600; color: #111827; font-size: 0.95rem;">{{ $comment->user->name ?? 'Siswa' }}</span>
                            <span style="color: #6b7280; font-size: 0.8rem; margin-left: 0.5rem;">{{ $comment->created_at->diffForHumans() }}</span>
                        </div>
                        <div style="color: #374151; font-size: 0.95rem; line-height: 1.5;">{{ $comment->body }}</div>
                    </div>
                </div>

                {{-- Replies (Instructor) --}}
                @foreach($comment->replies as $reply)
                    <div style="margin-top: 0.75rem; margin-left: 3.5rem; padding: 1rem; background: {{ $reply->is_pinned ? '#eff6ff' : '#f9fafb' }}; border-radius: 0.5rem; border: 1px solid {{ $reply->is_pinned ? '#bfdbfe' : '#f3f4f6' }};">
                        <div style="display: flex; gap: 0.75rem; align-items: center; margin-bottom: 0.5rem;">
                            <span style="background: #111827; color: #fff; font-size: 0.7rem; padding: 2px 6px; border-radius: 4px; font-weight: 600;">INSTRUKTUR</span>
                            <span style="font-weight: 600; color: #111827; font-size: 0.9rem;">{{ $merchant->name }}</span>
                            @if($reply->is_pinned)
                                <svg style="width: 14px; height: 14px; color: #2563eb;" fill="currentColor" viewBox="0 0 20 20"><path d="M9.828 3h3.982a2 2 0 011.992 2.181l-.637 7A2 2 0 0113.174 14H2.826a2 2 0 01-1.991-1.819l-.637-7a1.99 1.99 0 01.342-1.31L.5 3a2 2 0 012-2h3.672a2 2 0 011.414.586l.828.828A2 2 0 009.828 3zm-8.328 4l.637 7a.5.5 0 00.498.455h10.348a.5.5 0 00.498-.455l.637-7h-12.618z"></path></svg>
                            @endif
                        </div>
                        <div style="color: #374151; font-size: 0.95rem;">{{ $reply->body }}</div>
                    </div>
                @endforeach
            </div>
        @endforeach
        
        @if($lesson->comments->isEmpty())
            <div id="emptyState" style="text-align: center; color: #9ca3af; padding: 2rem;">Belum ada diskusi. Mulai percakapan sekarang!</div>
        @endif
    </div>
</div>

<script>
    const btnPost = document.getElementById('btnPostComment');
    const input = document.getElementById('commentInput');
    const list = document.getElementById('commentsList');
    const emptyState = document.getElementById('emptyState');
    const postUrl = "{{ route('student.app.lesson.comment.store', ['merchant' => $merchant->slug, 'lesson' => $lesson->id]) }}";

    btnPost.addEventListener('click', async () => {
        const body = input.value.trim();
        if(!body) return;

        btnPost.disabled = true;
        btnPost.innerText = '...';

        try {
            const res = await fetch(postUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': "{{ csrf_token() }}", 'Accept': 'application/json' },
                body: JSON.stringify({ body: body })
            });
            const json = await res.json();

            if(json.status === 'success') {
                input.value = '';
                if(emptyState) emptyState.remove();
                
                // Prepend new comment
                const html = `
                    <div class="comment-item" style="opacity: 0; animation: fadeIn 0.5s forwards;">
                        <div style="display: flex; gap: 1rem;">
                            <img src="${json.data.avatar}" style="width: 40px; height: 40px; border-radius: 50%;">
                            <div style="flex: 1;">
                                <div style="margin-bottom: 0.25rem;">
                                    <span style="font-weight: 600; color: #111827; font-size: 0.95rem;">${json.data.user_name}</span>
                                    <span style="color: #6b7280; font-size: 0.8rem; margin-left: 0.5rem;">${json.data.created_at}</span>
                                </div>
                                <div style="color: #374151; font-size: 0.95rem; line-height: 1.5;">${json.data.body}</div>
                            </div>
                        </div>
                    </div>
                `;
                list.insertAdjacentHTML('afterbegin', html);
            }
        } catch(e) {
            alert('Gagal mengirim komentar.');
        } finally {
            btnPost.disabled = false;
            btnPost.innerText = 'Kirim';
        }
    });
</script>
<style> @keyframes fadeIn { to { opacity: 1; } } </style>