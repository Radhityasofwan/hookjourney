<div class="overflow-x-auto">
    <table class="w-full text-sm text-left text-gray-500 border border-gray-200 rounded-lg">
        <thead class="text-xs text-gray-700 uppercase bg-gray-50">
            <tr>
                <th class="px-4 py-3">Ke-</th>
                <th class="px-4 py-3">Waktu Selesai</th>
                <th class="px-4 py-3 text-center">Skor</th>
                <th class="px-4 py-3 text-center">Status</th>
                {{-- <th class="px-4 py-3 text-right">Aksi</th> --}}
            </tr>
        </thead>
        <tbody>
            @foreach($attempts as $attempt)
                <tr class="bg-white border-b hover:bg-gray-50">
                    <td class="px-4 py-3 font-medium text-gray-900">
                        {{ $attempt->attempt_no }}
                    </td>
                    <td class="px-4 py-3">
                        {{ $attempt->created_at->format('d M Y, H:i') }}
                        <div class="text-xs text-gray-400">{{ $attempt->created_at->diffForHumans() }}</div>
                    </td>
                    <td class="px-4 py-3 text-center font-bold text-base {{ $attempt->score >= $passing_score ? 'text-success-600' : 'text-danger-600' }}">
                        {{ $attempt->score }}
                    </td>
                    <td class="px-4 py-3 text-center">
                        @if($attempt->is_passed)
                            <span class="bg-green-100 text-green-800 text-xs font-medium me-2 px-2.5 py-0.5 rounded dark:bg-green-900 dark:text-green-300">Lulus</span>
                        @else
                            <span class="bg-red-100 text-red-800 text-xs font-medium me-2 px-2.5 py-0.5 rounded dark:bg-red-900 dark:text-red-300">Gagal</span>
                        @endif
                    </td>
                    {{-- Opsi: Tambahkan tombol hapus per-item di sini jika diperlukan --}}
                </tr>
            @endforeach
        </tbody>
    </table>
    
    @if($attempts->isEmpty())
        <div class="p-4 text-center text-gray-500">
            Tidak ada riwayat pengerjaan.
        </div>
    @endif
</div>