<?php

use App\Models\Buku;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function fakeCoverImage(string $filename, int $minKilobytes = 0): UploadedFile
{
    $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

    $content = match ($extension) {
        'png' => base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='),
        'webp' => base64_decode('UklGRh4AAABXRUJQVlA4TBEAAAAvAAAAAAfQ//73v/+BiOh/AAA='),
        default => base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA='),
    };

    if ($minKilobytes > 0) {
        $targetBytes = $minKilobytes * 1024;
        if (strlen($content) < $targetBytes) {
            $content .= str_repeat("\0", $targetBytes - strlen($content));
        }
    }

    return UploadedFile::fake()->createWithContent($filename, $content);
}

test('unauthenticated users are redirected to login for buku cover and form routes', function () {
    $genre = Genre::create(['name' => 'Fiksi']);
    $buku = Buku::create([
        'judul' => 'Buku Lama',
        'harga' => 50000,
        'deskripsi' => 'Deskripsi buku lama',
        'genre_id' => $genre->id,
    ]);

    $this->get(route('buku.create'))->assertRedirect(route('login'));
    $this->post(route('buku.store'), [])->assertRedirect(route('login'));
    $this->get(route('buku.edit', $buku))->assertRedirect(route('login'));
    $this->put(route('buku.update', $buku), [])->assertRedirect(route('login'));
    $this->get(route('buku.download-cover', $buku))->assertRedirect(route('login'));
});

test('create form renders genre options and multipart file upload input', function () {
    $user = User::factory()->create();
    $fiksi = Genre::create(['name' => 'Fiksi']);
    $sejarah = Genre::create(['name' => 'Sejarah']);

    $response = $this->actingAs($user)->get(route('buku.create'));

    $response->assertOk();
    $response->assertSee('enctype="multipart/form-data"', false);
    $response->assertSee('name="genre_id"', false);
    $response->assertSee('name="gambar_cover"', false);
    $response->assertSee($fiksi->name);
    $response->assertSee($sejarah->name);
});

test('authenticated user can store a book with a valid genre and cover image', function (string $filename) {
    Storage::fake('public');
    $user = User::factory()->create();
    $genre = Genre::create(['name' => 'Sejarah']);
    $file = fakeCoverImage($filename);

    $response = $this->actingAs($user)->post(route('buku.store'), [
        'judul' => 'Sejarah Sleman',
        'harga' => 85000,
        'deskripsi' => 'Mengulas sejarah Kabupaten Sleman secara ringkas.',
        'genre_id' => $genre->id,
        'gambar_cover' => $file,
    ]);

    $response->assertRedirect(route('buku'));
    $buku = Buku::query()->where('judul', 'Sejarah Sleman')->first();
    expect($buku)->not->toBeNull();
    expect($buku->genre_id)->toBe($genre->id);
    expect($buku->gambar_cover)->toStartWith('buku/cover/');
    expect($buku->gambar_cover)->not->toContain(':\\');
    Storage::disk('public')->assertExists($buku->gambar_cover);
})->with([
    'jpg' => ['cover.jpg'],
    'jpeg' => ['cover.jpeg'],
    'png' => ['cover.png'],
    'webp' => ['cover.webp'],
]);

test('store rejects missing cover or invalid genre', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('buku.store'), [
        'judul' => 'Tanpa Cover dan Genre',
        'harga' => 75000,
        'deskripsi' => 'Deskripsi singkat.',
        'genre_id' => 9999,
    ]);

    $response->assertSessionHasErrors(['genre_id', 'gambar_cover']);
    $this->assertDatabaseMissing('bukus', ['judul' => 'Tanpa Cover dan Genre']);
    expect(Storage::disk('public')->allFiles('buku/cover'))->toBeEmpty();
});

test('store rejects unsupported cover file types', function (string $filename, string $mime) {
    Storage::fake('public');
    $user = User::factory()->create();
    $genre = Genre::create(['name' => 'Fiksi']);
    $file = UploadedFile::fake()->create($filename, 200, $mime);

    $response = $this->actingAs($user)->post(route('buku.store'), [
        'judul' => 'File Salah',
        'harga' => 70000,
        'deskripsi' => 'Deskripsi singkat.',
        'genre_id' => $genre->id,
        'gambar_cover' => $file,
    ]);

    $response->assertSessionHasErrors('gambar_cover');
    $this->assertDatabaseMissing('bukus', ['judul' => 'File Salah']);
    expect(Storage::disk('public')->allFiles('buku/cover'))->toBeEmpty();
})->with([
    'pdf document' => ['cover.pdf', 'application/pdf'],
    'gif image' => ['cover.gif', 'image/gif'],
    'text file' => ['cover.txt', 'text/plain'],
]);

test('store rejects cover images larger than 2 mb', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    $genre = Genre::create(['name' => 'Fiksi']);
    $file = fakeCoverImage('besar.jpg', 2049);

    $response = $this->actingAs($user)->post(route('buku.store'), [
        'judul' => 'Cover Terlalu Besar',
        'harga' => 70000,
        'deskripsi' => 'Deskripsi singkat.',
        'genre_id' => $genre->id,
        'gambar_cover' => $file,
    ]);

    $response->assertSessionHasErrors('gambar_cover');
    $this->assertDatabaseMissing('bukus', ['judul' => 'Cover Terlalu Besar']);
    expect(Storage::disk('public')->allFiles('buku/cover'))->toBeEmpty();
});

test('edit form displays current genre as selected and previews stored cover', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    $genreA = Genre::create(['name' => 'Fiksi']);
    $genreB = Genre::create(['name' => 'Sains']);
    $coverPath = fakeCoverImage('lama.jpg')->store('buku/cover', 'public');
    $buku = Buku::create([
        'judul' => 'Buku Edit',
        'harga' => 90000,
        'deskripsi' => 'Deskripsi buku edit.',
        'genre_id' => $genreB->id,
        'gambar_cover' => $coverPath,
    ]);

    $response = $this->actingAs($user)->get(route('buku.edit', $buku));

    $response->assertOk();
    $response->assertSee('enctype="multipart/form-data"', false);
    $response->assertSee('storage/'.$coverPath);
    $response->assertSee(route('buku.download-cover', $buku));
    expect($response->getContent())->toMatch('/<option value="'.$genreB->id.'"[^>]*selected/i');
    expect($response->getContent())->not->toMatch('/<option value="'.$genreA->id.'"[^>]*selected/i');
});

test('updating a book without a new cover preserves the existing cover and updates genre', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    $genreA = Genre::create(['name' => 'Fiksi']);
    $genreB = Genre::create(['name' => 'Biografi']);
    $coverPath = fakeCoverImage('awal.png')->store('buku/cover', 'public');
    $buku = Buku::create([
        'judul' => 'Judul Awal',
        'harga' => 80000,
        'deskripsi' => 'Deskripsi awal.',
        'genre_id' => $genreA->id,
        'gambar_cover' => $coverPath,
    ]);

    $response = $this->actingAs($user)->put(route('buku.update', $buku), [
        'judul' => 'Judul Baru',
        'harga' => 95000,
        'deskripsi' => 'Deskripsi baru.',
        'genre_id' => $genreB->id,
    ]);

    $response->assertRedirect(route('buku'));
    $buku->refresh();
    expect($buku->judul)->toBe('Judul Baru');
    expect($buku->genre_id)->toBe($genreB->id);
    expect($buku->gambar_cover)->toBe($coverPath);
    Storage::disk('public')->assertExists($coverPath);
});

test('updating a book with a new cover replaces the path and deletes the old file', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    $genre = Genre::create(['name' => 'Fiksi']);
    $oldPath = fakeCoverImage('lama.jpg')->store('buku/cover', 'public');
    $buku = Buku::create([
        'judul' => 'Buku Lama',
        'harga' => 80000,
        'deskripsi' => 'Deskripsi lama.',
        'genre_id' => $genre->id,
        'gambar_cover' => $oldPath,
    ]);
    $newFile = fakeCoverImage('baru.png');

    $response = $this->actingAs($user)->put(route('buku.update', $buku), [
        'judul' => 'Buku Lama',
        'harga' => 80000,
        'deskripsi' => 'Deskripsi lama.',
        'genre_id' => $genre->id,
        'gambar_cover' => $newFile,
    ]);

    $response->assertRedirect(route('buku'));
    $buku->refresh();
    expect($buku->gambar_cover)->not->toBe($oldPath);
    expect($buku->gambar_cover)->toStartWith('buku/cover/');
    Storage::disk('public')->assertExists($buku->gambar_cover);
    Storage::disk('public')->assertMissing($oldPath);
});

test('updating a book with an invalid cover keeps the old cover intact', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    $genre = Genre::create(['name' => 'Fiksi']);
    $oldPath = fakeCoverImage('lama.jpg')->store('buku/cover', 'public');
    $buku = Buku::create([
        'judul' => 'Buku Tetap',
        'harga' => 80000,
        'deskripsi' => 'Deskripsi tetap.',
        'genre_id' => $genre->id,
        'gambar_cover' => $oldPath,
    ]);

    $response = $this->actingAs($user)->put(route('buku.update', $buku), [
        'judul' => 'Buku Tetap',
        'harga' => 80000,
        'deskripsi' => 'Deskripsi tetap.',
        'genre_id' => $genre->id,
        'gambar_cover' => UploadedFile::fake()->create('bukan-gambar.pdf', 100, 'application/pdf'),
    ]);

    $response->assertSessionHasErrors('gambar_cover');
    $buku->refresh();
    expect($buku->gambar_cover)->toBe($oldPath);
    Storage::disk('public')->assertExists($oldPath);
});

test('buku index renders cover image for books with cover and fallback for books without cover', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    $genre = Genre::create(['name' => 'Sastra']);
    $coverPath = fakeCoverImage('ada-cover.jpg')->store('buku/cover', 'public');

    $withCover = Buku::create([
        'judul' => 'Buku Bercover',
        'harga' => 100000,
        'deskripsi' => 'Memiliki gambar cover.',
        'genre_id' => $genre->id,
        'gambar_cover' => $coverPath,
    ]);

    Buku::create([
        'judul' => 'Buku Lama Tanpa Cover',
        'harga' => 60000,
        'deskripsi' => 'Data lama sebelum fitur cover.',
        'genre_id' => $genre->id,
        'gambar_cover' => null,
    ]);

    $response = $this->actingAs($user)->get(route('buku'));

    $response->assertOk();
    $response->assertSee('Buku Bercover');
    $response->assertSee('storage/'.$coverPath);
    $response->assertSee(route('buku.download-cover', $withCover));
    $response->assertSee('Buku Lama Tanpa Cover');
    $response->assertSee('Belum ada cover');
});

test('download cover sends recognizable attachment filename and returns 404 when empty or missing', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    $genre = Genre::create(['name' => 'Fiksi']);
    $coverPath = fakeCoverImage('cover-asli.png')->store('buku/cover', 'public');

    $bukuWithCover = Buku::create([
        'judul' => 'Laskar Pelangi',
        'harga' => 85000,
        'deskripsi' => 'Novel legendaris.',
        'genre_id' => $genre->id,
        'gambar_cover' => $coverPath,
    ]);

    $bukuWithoutCover = Buku::create([
        'judul' => 'Buku Tanpa Cover',
        'harga' => 50000,
        'deskripsi' => 'Belum punya cover.',
        'genre_id' => $genre->id,
        'gambar_cover' => null,
    ]);

    $bukuMissingFile = Buku::create([
        'judul' => 'Buku File Hilang',
        'harga' => 55000,
        'deskripsi' => 'Path ada tapi file terhapus.',
        'genre_id' => $genre->id,
        'gambar_cover' => 'buku/cover/tidak-ada.jpg',
    ]);

    $this->actingAs($user)
        ->get(route('buku.download-cover', $bukuWithCover))
        ->assertOk()
        ->assertDownload('laskar-pelangi.png');

    $this->actingAs($user)
        ->get(route('buku.download-cover', $bukuWithoutCover))
        ->assertNotFound();

    $this->actingAs($user)
        ->get(route('buku.download-cover', $bukuMissingFile))
        ->assertNotFound();
});

test('deleting a book also removes its stored cover file', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    $genre = Genre::create(['name' => 'Fiksi']);
    $coverPath = fakeCoverImage('hapus.jpg')->store('buku/cover', 'public');
    $buku = Buku::create([
        'judul' => 'Buku Dihapus',
        'harga' => 70000,
        'deskripsi' => 'Akan dihapus.',
        'genre_id' => $genre->id,
        'gambar_cover' => $coverPath,
    ]);

    $response = $this->actingAs($user)->delete(route('buku.destroy', $buku));

    $response->assertRedirect(route('buku'));
    $this->assertModelMissing($buku);
    Storage::disk('public')->assertMissing($coverPath);
});
