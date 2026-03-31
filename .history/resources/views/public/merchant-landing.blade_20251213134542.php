<section class="max-w-5xl mx-auto px-4 pb-10">
  <div class="bg-white border rounded-2xl p-6 md:p-10">
    <h2 class="text-xl md:text-2xl font-bold">Minta Undangan</h2>
    <p class="mt-2 text-gray-600 text-sm">
      Karena kelas ini invite-only, masukkan email untuk minta akses. Merchant akan approve & mengirim link undangan.
    </p>

    @if(session('invite_requested'))
      <div class="mt-4 rounded-xl border p-4 text-sm text-green-700 bg-green-50">
        Permintaan terkirim ✅ Silakan tunggu undangan dari merchant.
      </div>
    @endif

    <form method="POST" action="/{{ $merchant->slug }}/request-invite" class="mt-4 flex flex-col md:flex-row gap-3">
      @csrf
      <input
        type="email"
        name="email"
        required
        value="{{ old('email') }}"
        placeholder="email kamu"
        class="w-full md:flex-1 rounded-xl border px-4 py-3"
      />
      <button
        type="submit"
        class="rounded-xl px-5 py-3 text-white font-semibold"
        style="background: {{ $theme }};"
      >
        Kirim
      </button>
    </form>

    @error('email')
      <div class="mt-2 text-sm text-red-600">{{ $message }}</div>
    @enderror
  </div>
</section>
