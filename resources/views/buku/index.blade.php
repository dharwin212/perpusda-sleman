<x-layout>
    <main class="min-h-[calc(100vh-4.5rem)] bg-slate-50">
        <div class="mx-auto max-w-7xl px-5 py-12 sm:px-8 sm:py-16 lg:px-12">
            <header class="mb-8 flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
                <div class="max-w-2xl">
                    <h1 class="text-3xl font-semibold tracking-tight text-slate-900 sm:text-4xl">Ini adalah buku</h1>
                    <p class="mt-3 text-base leading-7 text-slate-600">Jelajahi koleksi buku pilihan kami di Perpusda Sleman</p>
                    <div aria-hidden="true" class="mt-6 h-1 w-16 rounded-full bg-gradient-to-r from-sky-600 to-sky-300"></div>
                </div>
                <div>
                    <a href="{{ route('buku.create') }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-sky-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-600">
                        Tambah Buku
                    </a>
                </div>
            </header>

            <section aria-labelledby="katalog-filter-heading"
                class="mb-8 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/5 sm:p-6">
                <h2 id="katalog-filter-heading" class="sr-only">Pencarian dan Filter Katalog Buku</h2>

                <form action="{{ route('buku') }}" method="GET" class="space-y-4">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div class="space-y-1.5">
                            <label for="q" class="block text-sm font-medium text-slate-700">Cari Buku</label>
                            <input type="text" id="q" name="q" value="{{ old('q', $filters['q']) }}"
                                maxlength="100" placeholder="Judul atau deskripsi..."
                                aria-describedby="@error('q') q-error @enderror"
                                @error('q') aria-invalid="true" @enderror
                                class="min-h-11 w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:ring-4 focus:ring-sky-500/10 {{ $errors->has('q') ? 'border-red-500 focus:border-red-600' : 'border-slate-300 hover:border-slate-400 focus:border-sky-500' }}">
                            @error('q')
                                <p id="q-error" role="alert" class="text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="space-y-1.5">
                            <label for="genre_id" class="block text-sm font-medium text-slate-700">Genre</label>
                            <select id="genre_id" name="genre_id"
                                aria-describedby="@error('genre_id') genre_id-error @enderror"
                                @error('genre_id') aria-invalid="true" @enderror
                                class="min-h-11 w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none transition focus:ring-4 focus:ring-sky-500/10 {{ $errors->has('genre_id') ? 'border-red-500 focus:border-red-600' : 'border-slate-300 hover:border-slate-400 focus:border-sky-500' }}">
                                <option value="">Semua Genre</option>
                                @foreach ($genres as $genre)
                                    <option value="{{ $genre->id }}"
                                        @selected((string) old('genre_id', $filters['genre_id']) === (string) $genre->id)>
                                        {{ $genre->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('genre_id')
                                <p id="genre_id-error" role="alert" class="text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="space-y-1.5">
                            <label for="harga_min" class="block text-sm font-medium text-slate-700">Harga Minimum</label>
                            <input type="number" id="harga_min" name="harga_min"
                                value="{{ old('harga_min', $filters['harga_min']) }}" min="0" step="1"
                                placeholder="Contoh: 50000"
                                aria-describedby="@error('harga_min') harga_min-error @enderror"
                                @error('harga_min') aria-invalid="true" @enderror
                                class="min-h-11 w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:ring-4 focus:ring-sky-500/10 {{ $errors->has('harga_min') ? 'border-red-500 focus:border-red-600' : 'border-slate-300 hover:border-slate-400 focus:border-sky-500' }}">
                            @error('harga_min')
                                <p id="harga_min-error" role="alert" class="text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="space-y-1.5">
                            <label for="harga_max" class="block text-sm font-medium text-slate-700">Harga Maksimum</label>
                            <input type="number" id="harga_max" name="harga_max"
                                value="{{ old('harga_max', $filters['harga_max']) }}" min="0" step="1"
                                placeholder="Contoh: 150000"
                                aria-describedby="@error('harga_max') harga_max-error @enderror"
                                @error('harga_max') aria-invalid="true" @enderror
                                class="min-h-11 w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:ring-4 focus:ring-sky-500/10 {{ $errors->has('harga_max') ? 'border-red-500 focus:border-red-600' : 'border-slate-300 hover:border-slate-400 focus:border-sky-500' }}">
                            @error('harga_max')
                                <p id="harga_max-error" role="alert" class="text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="flex flex-col gap-3 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-sm text-slate-600">
                            @if ($bukuList->total() > 0 && $bukuList->count() > 0)
                                Menampilkan <span class="font-semibold text-slate-900">{{ $bukuList->firstItem() }}–{{ $bukuList->lastItem() }}</span>
                                dari <span class="font-semibold text-slate-900">{{ $bukuList->total() }}</span> buku
                            @else
                                Menampilkan <span class="font-semibold text-slate-900">0</span>
                                dari <span class="font-semibold text-slate-900">{{ $bukuList->total() }}</span> buku
                            @endif
                        </p>

                        <div class="flex flex-wrap items-center gap-2.5">
                            <a href="{{ route('buku') }}"
                                class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-600">
                                Reset
                            </a>
                            <button type="submit"
                                class="inline-flex min-h-10 items-center justify-center rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-sky-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-600">
                                Cari &amp; Filter
                            </button>
                        </div>
                    </div>
                </form>
            </section>

            @if ($bukuList->isNotEmpty())
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($bukuList as $buku)
                        <x-card :buku="$buku" />
                    @endforeach
                </div>

                @if ($bukuList->hasPages())
                    <div class="mt-8">
                        {{ $bukuList->links() }}
                    </div>
                @endif
            @else
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center shadow-sm">
                    <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-xl border border-sky-100 bg-sky-50 text-sky-600">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                    </div>
                    @if ($hasActiveFilters)
                        <h2 class="text-lg font-semibold text-slate-900">Tidak ada buku yang cocok</h2>
                        <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-600">
                            Tidak ditemukan buku yang sesuai dengan kata kunci atau filter yang Anda pilih.
                        </p>
                        <div class="mt-5">
                            <a href="{{ route('buku') }}"
                                class="inline-flex min-h-10 items-center justify-center rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-sky-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-600">
                                Reset Filter
                            </a>
                        </div>
                    @elseif ($bukuList->total() > 0)
                        <h2 class="text-lg font-semibold text-slate-900">Halaman tidak memiliki data</h2>
                        <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-600">
                            Halaman yang Anda buka berada di luar jangkauan jumlah halaman katalog saat ini.
                        </p>
                        <div class="mt-5">
                            <a href="{{ route('buku') }}"
                                class="inline-flex min-h-10 items-center justify-center rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-sky-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-600">
                                Kembali ke Halaman 1
                            </a>
                        </div>
                    @else
                        <h2 class="text-lg font-semibold text-slate-900">Belum ada buku di katalog</h2>
                        <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-600">
                            Belum ada koleksi buku yang tersimpan di Perpusda Sleman.
                        </p>
                        <div class="mt-5">
                            <a href="{{ route('buku.create') }}"
                                class="inline-flex min-h-10 items-center justify-center rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-sky-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-600">
                                Tambah Buku
                            </a>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </main>
</x-layout>
