<?php

namespace Database\Factories;

use App\Models\Buku;
use App\Models\Genre;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Buku>
 */
class BukuFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $katalog = [
            [
                'judul' => 'Jejak Sejarah Bumi Mataram',
                'deskripsi' => 'Menelusuri jejak sejarah kerajaan Mataram di bumi Yogyakarta dan wilayah Sleman hingga masa modern.',
            ],
            [
                'judul' => 'Panduan Praktis Pemrograman Web',
                'deskripsi' => 'Pengenalan teknologi web modern untuk membangun katalog perpustakaan digital yang responsif dan aman.',
            ],
            [
                'judul' => 'Cerita Rakyat Lereng Merapi',
                'deskripsi' => 'Kumpulan kisah sastra dan legenda masyarakat di sekitar Gunung Merapi dan Kabupaten Sleman.',
            ],
            [
                'judul' => 'Mengenal Bumi dan Tata Surya',
                'deskripsi' => 'Buku sains populer tentang planet bumi, atmosfer, serta fenomena alam di ruang angkasa.',
            ],
            [
                'judul' => 'Biografi Tokoh Pendidikan Nusantara',
                'deskripsi' => 'Kisah perjuangan para pelopor pendidikan nasional dalam membangun akses literasi untuk generasi muda.',
            ],
            [
                'judul' => 'Dasar-Dasar Basis Data Relasional',
                'deskripsi' => 'Pembahasan terstruktur tentang perancangan tabel, relasi data, dan optimasi query untuk aplikasi teknologi informasi.',
            ],
            [
                'judul' => 'Senja di Perpustakaan Kota',
                'deskripsi' => 'Novel fiksi hangat tentang persahabatan para pembaca setia yang bertemu di ruang baca daerah.',
            ],
            [
                'judul' => 'Ekologi Hutan Tropis Indonesia',
                'deskripsi' => 'Kajian nonfiksi mengenai keanekaragaman hayati dan pelestarian lingkungan bumi di kepulauan Nusantara.',
            ],
            [
                'judul' => 'Misteri Naskah Kuno Keraton',
                'deskripsi' => 'Petualangan pustakawan muda menelusuri petunjuk sejarah dari manuskrip kuno yang hilang.',
            ],
            [
                'judul' => 'Seni Menulis Esai dan Sastra',
                'deskripsi' => 'Panduan menyusun gagasan jernih, riset pustaka, dan teknik bercerita bagi penulis pemula.',
            ],
            [
                'judul' => 'Arsitektur Tradisional Jawa',
                'deskripsi' => 'Ulasan budaya dan sejarah bangunan joglo serta nilai filosofi tata ruang masyarakat Jawa.',
            ],
            [
                'judul' => 'Logika Algoritma untuk Pemula',
                'deskripsi' => 'Latihan pemecahan masalah komputasi dan struktur data secara bertahap dengan contoh aplikatif.',
            ],
        ];

        $sample = fake()->randomElement($katalog);
        $suffix = fake()->optional(0.45)->randomElement([
            'Edisi Revisi',
            'Jilid 1',
            'Jilid 2',
            'Seri Lengkap',
            'Pengantar',
        ]);

        $judul = $suffix !== null ? "{$sample['judul']} ({$suffix})" : $sample['judul'];

        return [
            'judul' => $judul,
            'harga' => fake()->numberBetween(5, 50) * 5000,
            'deskripsi' => $sample['deskripsi'],
            'genre_id' => fn () => $this->getRandomRecycledModel(Genre::class)?->getKey()
                ?? Genre::query()->inRandomOrder()->value('id')
                ?? Genre::factory(),
            'gambar_cover' => fn () => 'buku/cover/cover-'.Str::lower(Str::random(10)).'.png',
        ];
    }

    /**
     * Indicate that the book does not have a cover image.
     */
    public function tanpaCover(): static
    {
        return $this->state(fn (array $attributes): array => [
            'gambar_cover' => null,
        ]);
    }
}
