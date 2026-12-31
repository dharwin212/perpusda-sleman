<?php

namespace Database\Seeders;

use App\Models\Buku;
use App\Models\Genre;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Storage;

class BukuSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $genres = Genre::query()->get();

        if ($genres->isEmpty()) {
            $genres = Genre::factory()->count(6)->create();
        }

        static::seedForGenres($genres);
    }

    /**
     * Seed 30 realistic books distributed across the given genres.
     *
     * @param  Collection<int, Genre>  $genres
     */
    public static function seedForGenres(Collection $genres): void
    {
        $seededBooks = collect()
            ->merge(Buku::factory()->count(19)->recycle($genres)->create())
            ->merge(Buku::factory()->count(5)->tanpaCover()->recycle($genres)->create())
            ->push(
                Buku::factory()->tanpaCover()->recycle($genres)->create([
                    'judul' => 'Sejarah Perpustakaan Sleman',
                    'harga' => 45000,
                    'deskripsi' => 'Dokumentasi sejarah layanan literasi dan arsip daerah di Kabupaten Sleman.',
                ]),
            );

        $featuredBooks = [
            [
                'judul' => 'Negeri 5 Menara',
                'harga' => 95000,
                'deskripsi' => 'Alif belajar di Pondok Madani bersama lima sahabat dan memegang prinsip man jadda wajada.',
            ],
            [
                'judul' => 'Laut Bercerita',
                'harga' => 115000,
                'deskripsi' => 'Biru Laut dan kawan-kawannya memperjuangkan keadilan pada masa Orde Baru.',
            ],
            [
                'judul' => 'Filosofi Teras',
                'harga' => 85000,
                'deskripsi' => 'Pengenalan Stoisisme dan penerapannya untuk mengelola emosi serta menghadapi hal di luar kendali.',
            ],
            [
                'judul' => 'Bumi Manusia',
                'harga' => 95000,
                'deskripsi' => 'Minke, pemuda pribumi terpelajar pada masa kolonial, menghadapi ketidakadilan sosial di bumi Nusantara.',
            ],
            [
                'judul' => 'Laskar Pelangi',
                'harga' => 85000,
                'deskripsi' => 'Ikal dan teman-temannya berjuang mempertahankan sekolah sederhana di Belitung bersama Bu Muslimah.',
            ],
        ];

        foreach ($featuredBooks as $attributes) {
            $seededBooks->push(
                Buku::factory()->recycle($genres)->create($attributes),
            );
        }

        static::writeSampleCovers($seededBooks);
    }

    /**
     * Write sample PNG cover files for seeded books that have a cover path.
     *
     * @param  SupportCollection<int, Buku>  $books
     */
    private static function writeSampleCovers(SupportCollection $books): void
    {
        $publicRoot = str_replace('\\', '/', Storage::disk('public')->path(''));
        $isTestingFakeDisk = str_contains($publicRoot, 'framework/testing');

        if (app()->runningUnitTests() && ! $isTestingFakeDisk) {
            return;
        }

        $defaultCoverPath = public_path('images/default-cover.png');
        $coverBytes = is_file($defaultCoverPath)
            ? (file_get_contents($defaultCoverPath) ?: '')
            : base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        foreach ($books as $buku) {
            if (filled($buku->gambar_cover) && ! Storage::disk('public')->exists($buku->gambar_cover)) {
                Storage::disk('public')->put($buku->gambar_cover, $coverBytes);
            }
        }
    }
}
