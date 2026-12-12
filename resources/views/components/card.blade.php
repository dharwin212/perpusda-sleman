<article class="group relative flex h-full min-h-64 flex-col overflow-hidden rounded-2xl border border-sky-100 bg-white p-6 shadow-sm shadow-slate-900/5 transition duration-300 hover:-translate-y-1 hover:border-sky-200 hover:shadow-xl hover:shadow-sky-900/5">
    <div aria-hidden="true" class="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-sky-400/70 to-transparent opacity-60 transition-opacity duration-300 group-hover:opacity-100"></div>

    <div class="mb-5 overflow-hidden rounded-xl border border-slate-100 bg-slate-100 aspect-[4/3]">
        @if ($buku->gambar_cover)
            <img src="{{ asset('storage/' . $buku->gambar_cover) }}"
                alt="Cover {{ $buku->judul }}"
                class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
        @else
            <div class="flex h-full w-full flex-col items-center justify-center gap-2 bg-gradient-to-br from-sky-50 via-slate-50 to-slate-100 px-4 text-center text-slate-500">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl border border-sky-100 bg-white text-sky-600 shadow-sm">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                </div>
                <span class="text-xs font-medium text-slate-500">Belum ada cover</span>
            </div>
        @endif
    </div>

    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <h2 class="text-lg font-semibold leading-6 tracking-tight text-slate-900 transition-colors duration-200 group-hover:text-sky-800">
                {{ $buku->judul }}
            </h2>
        </div>
        <span class="shrink-0 rounded-lg border border-sky-100 bg-sky-50 px-3 py-1.5 text-xs font-semibold text-sky-800">
            Rp {{ number_format($buku->harga, 0, ',', '.') }}
        </span>
    </div>

    <div aria-hidden="true" class="my-4 h-px bg-gradient-to-r from-sky-200 via-slate-200 to-transparent"></div>

    @if ($buku->genre)
        <p class="mb-1 text-base font-bold text-red-500">{{ $buku->genre->name }}</p>
    @endif

    <p class="mb-5 text-sm leading-7 text-slate-600">
        {{ $buku->deskripsi }}
    </p>

    <div class="mt-auto flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4">
        @if ($buku->gambar_cover)
            <a href="{{ route('buku.download-cover', $buku) }}"
                class="inline-flex items-center gap-1.5 rounded-lg border border-sky-200 bg-sky-50 px-3 py-2 text-xs font-semibold text-sky-700 transition hover:bg-sky-100 hover:text-sky-900">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                </svg>
                Unduh Cover
            </a>
        @endif

        <a href="{{ route('buku.edit', $buku->id) }}"
            class="inline-flex items-center rounded-lg bg-amber-400 px-3 py-2 text-xs font-bold text-white transition hover:bg-amber-500">
            Edit
        </a>

        <form action="{{ route('buku.destroy', $buku->id) }}" method="POST" class="ml-auto">
            @csrf
            @method('DELETE')
            <button type="submit"
                class="inline-flex items-center rounded-lg bg-red-600 px-3 py-2 text-xs font-bold text-white transition hover:bg-red-700">
                Hapus
            </button>
        </form>
    </div>
</article>
