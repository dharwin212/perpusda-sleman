<?php

use App\Models\Buku;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

test('user factory supports default, unverified, and petugas states', function () {
    $defaultUser = User::factory()->create();
    $unverifiedUser = User::factory()->unverified()->create();
    $petugas = User::factory()->petugas()->create();

    expect($defaultUser->email_verified_at)->not->toBeNull();
    expect($unverifiedUser->email_verified_at)->toBeNull();
    expect($petugas->name)->toBe('Ridwan');
    expect($petugas->email)->toBe('rdhwn@gmail.com');
});

test('genre factory generates distinct realistic genre names without duplicates', function () {
    $genres = Genre::factory()->count(12)->create();

    expect($genres)->toHaveCount(12);
    expect($genres->pluck('name')->unique())->toHaveCount(12);
});

test('buku factory reuses existing genres, falls back when empty, and supports tanpaCover state', function () {
    $firstBook = Buku::factory()->create();

    expect(Genre::count())->toBe(1);
    expect($firstBook->genre_id)->toBe(Genre::query()->value('id'));
    expect($firstBook->gambar_cover)->toStartWith('buku/cover/');
    expect($firstBook->harga)->toBeGreaterThanOrEqual(25000)->toBeLessThanOrEqual(250000);
    expect($firstBook->harga % 5000)->toBe(0);

    Buku::factory()->count(5)->create();

    expect(Genre::count())->toBe(1);

    $extraGenres = Genre::factory()->count(2)->create();
    $recycledBooks = Buku::factory()->count(4)->recycle($extraGenres)->create();

    expect($recycledBooks->pluck('genre_id')->unique()->diff($extraGenres->pluck('id')))->toBeEmpty();

    $withoutCover = Buku::factory()->tanpaCover()->create();

    expect($withoutCover->gambar_cover)->toBeNull();
});

test('database seeder populates users, genres, and 30 books ready for login, cover, filter, and pagination', function () {
    Storage::fake('public');

    $this->seed();

    expect(User::query()->where('email', 'rdhwn@gmail.com')->exists())->toBeTrue();
    expect(Genre::count())->toBeGreaterThanOrEqual(5)->toBeLessThanOrEqual(8);
    expect(Buku::count())->toBe(30);
    expect(Buku::query()->whereNull('gambar_cover')->count())->toBeGreaterThanOrEqual(5);

    $loginResponse = $this->post(route('login.store'), [
        'email' => 'rdhwn@gmail.com',
        'password' => 'password',
    ]);

    $loginResponse->assertRedirect(route('beranda'));

    $catalogPage1 = $this->get(route('buku'));
    $catalogPage1->assertOk();
    $catalogPage1->assertSee('Menampilkan');
    $catalogPage1->assertSee('1–9');
    $catalogPage1->assertSee('30');
    $catalogPage1->assertSee('Belum ada cover');
    $catalogPage1->assertSee('Unduh Cover');

    $catalogPage3 = $this->get(route('buku', ['page' => 3]));
    $catalogPage3->assertOk();
    $catalogPage3->assertSee('19–27');

    $bookWithCover = Buku::query()->whereNotNull('gambar_cover')->firstOrFail();
    $bookWithoutCover = Buku::query()->whereNull('gambar_cover')->firstOrFail();

    $this->get(route('buku.download-cover', $bookWithCover))->assertOk();
    $this->get(route('buku.download-cover', $bookWithoutCover))->assertNotFound();
});
