<?php

use App\Models\Buku;
use App\Models\Genre;
use App\Models\User;

test('catalog page renders search form, genre options, reset link, add button, and result summary', function () {
    $user = User::factory()->create();
    $fiksi = Genre::create(['name' => 'Fiksi']);
    $sejarah = Genre::create(['name' => 'Sejarah']);

    Buku::create([
        'judul' => 'Bumi Manusia',
        'harga' => 95000,
        'deskripsi' => 'Novel sejarah pergerakan.',
        'genre_id' => $fiksi->id,
    ]);

    $response = $this->actingAs($user)->get(route('buku'));

    $response->assertOk();
    $response->assertSee('action="'.route('buku').'"', false);
    $response->assertSee('method="GET"', false);
    $response->assertSee('name="q"', false);
    $response->assertSee('name="genre_id"', false);
    $response->assertSee('name="harga_min"', false);
    $response->assertSee('name="harga_max"', false);
    $response->assertSee('Semua Genre');
    $response->assertSee($fiksi->name);
    $response->assertSee($sejarah->name);
    $response->assertSee(route('buku.create'));
    $response->assertSee('Tambah Buku');
    $response->assertSee('Reset');
    $response->assertSee('Menampilkan');
    $response->assertSee('1–1');
    $response->assertSee('dari');
    $response->assertSee('1');
});

test('search matches book title or description and ignores empty keyword', function () {
    $user = User::factory()->create();
    $genre = Genre::create(['name' => 'Fiksi']);

    Buku::create([
        'judul' => 'Bumi',
        'harga' => 75000,
        'deskripsi' => 'Kisah dunia paralel.',
        'genre_id' => $genre->id,
    ]);

    Buku::create([
        'judul' => 'Rantau 1 Muara',
        'harga' => 95000,
        'deskripsi' => 'Petualangan di belahan bumi lain.',
        'genre_id' => $genre->id,
    ]);

    Buku::create([
        'judul' => 'Laskar Pelangi',
        'harga' => 85000,
        'deskripsi' => 'Persahabatan di Belitung.',
        'genre_id' => $genre->id,
    ]);

    $searchResponse = $this->actingAs($user)->get(route('buku', ['q' => 'bumi']));

    $searchResponse->assertOk();
    $searchResponse->assertSee('Bumi');
    $searchResponse->assertSee('Rantau 1 Muara');
    $searchResponse->assertDontSee('Laskar Pelangi');
    $searchResponse->assertSee('value="bumi"', false);

    $emptyResponse = $this->actingAs($user)->get(route('buku', ['q' => '   ']));

    $emptyResponse->assertOk();
    $emptyResponse->assertSee('Bumi');
    $emptyResponse->assertSee('Rantau 1 Muara');
    $emptyResponse->assertSee('Laskar Pelangi');
});

test('search OR condition stays grouped when combined with genre and price filters', function () {
    $user = User::factory()->create();
    $fiksi = Genre::create(['name' => 'Fiksi']);
    $sains = Genre::create(['name' => 'Sains']);

    Buku::create([
        'judul' => 'Bumi dan Manusia',
        'harga' => 100000,
        'deskripsi' => 'Cerita sastra.',
        'genre_id' => $fiksi->id,
    ]);

    Buku::create([
        'judul' => 'Rantau Jauh',
        'harga' => 100000,
        'deskripsi' => 'Tentang planet bumi yang luas.',
        'genre_id' => $sains->id,
    ]);

    Buku::create([
        'judul' => 'Langit Senja',
        'harga' => 200000,
        'deskripsi' => 'Mengamati bumi dari orbit.',
        'genre_id' => $fiksi->id,
    ]);

    $response = $this->actingAs($user)->get(route('buku', [
        'q' => 'bumi',
        'genre_id' => $fiksi->id,
        'harga_min' => 50000,
        'harga_max' => 150000,
    ]));

    $response->assertOk();
    $response->assertSee('Bumi dan Manusia');
    $response->assertDontSee('Rantau Jauh');
    $response->assertDontSee('Langit Senja');
    expect($response->getContent())->toMatch('/<option value="'.$fiksi->id.'"[^>]*selected/i');
});

test('catalog filters by genre and optional price bounds inclusively', function () {
    $user = User::factory()->create();
    $fiksi = Genre::create(['name' => 'Fiksi']);
    $sejarah = Genre::create(['name' => 'Sejarah']);

    Buku::create(['judul' => 'Buku Gratis', 'harga' => 0, 'deskripsi' => 'Gratis.', 'genre_id' => $fiksi->id]);
    Buku::create(['judul' => 'Buku Murah', 'harga' => 50000, 'deskripsi' => 'Murah.', 'genre_id' => $fiksi->id]);
    Buku::create(['judul' => 'Buku Sedang', 'harga' => 100000, 'deskripsi' => 'Sedang.', 'genre_id' => $fiksi->id]);
    Buku::create(['judul' => 'Buku Mahal', 'harga' => 150000, 'deskripsi' => 'Mahal.', 'genre_id' => $fiksi->id]);
    Buku::create(['judul' => 'Buku Sejarah', 'harga' => 100000, 'deskripsi' => 'Sejarah.', 'genre_id' => $sejarah->id]);

    $minOnly = $this->actingAs($user)->get(route('buku', ['harga_min' => 100000]));

    $minOnly->assertOk();
    $minOnly->assertDontSee('Buku Gratis');
    $minOnly->assertDontSee('Buku Murah');
    $minOnly->assertSee('Buku Sedang');
    $minOnly->assertSee('Buku Mahal');
    $minOnly->assertSee('Buku Sejarah');

    $maxOnly = $this->actingAs($user)->get(route('buku', ['harga_max' => 50000]));

    $maxOnly->assertOk();
    $maxOnly->assertSee('Buku Gratis');
    $maxOnly->assertSee('Buku Murah');
    $maxOnly->assertDontSee('Buku Sedang');

    $bothWithGenre = $this->actingAs($user)->get(route('buku', [
        'genre_id' => $fiksi->id,
        'harga_min' => 0,
        'harga_max' => 100000,
    ]));

    $bothWithGenre->assertOk();
    $bothWithGenre->assertSee('Buku Gratis');
    $bothWithGenre->assertSee('Buku Murah');
    $bothWithGenre->assertSee('Buku Sedang');
    $bothWithGenre->assertDontSee('Buku Mahal');
    $bothWithGenre->assertDontSee('Buku Sejarah');
});

test('catalog rejects invalid search length, genre_id, and price bounds with readable messages', function (array $query, string $errorKey, string $expectedMessage) {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('buku', $query));

    $response->assertRedirect(route('buku'));
    $response->assertSessionHasErrors($errorKey);

    $followed = $this->actingAs($user)->followingRedirects()->get(route('buku', $query));

    $followed->assertOk();
    $followed->assertSee($expectedMessage);
})->with([
    'keyword too long' => [
        ['q' => str_repeat('a', 101)],
        'q',
        'Kata kunci pencarian maksimal 100 karakter.',
    ],
    'nonexistent genre' => [
        ['genre_id' => 99999],
        'genre_id',
        'Genre yang dipilih tidak ditemukan.',
    ],
    'negative minimum price' => [
        ['harga_min' => -1000],
        'harga_min',
        'Harga minimum tidak boleh kurang dari 0.',
    ],
    'non-integer maximum price' => [
        ['harga_max' => 'mahal'],
        'harga_max',
        'Harga maksimum harus berupa bilangan bulat.',
    ],
    'maximum price lower than minimum price' => [
        ['harga_min' => 120000, 'harga_max' => 70000],
        'harga_max',
        'Harga maksimum tidak boleh lebih kecil daripada harga minimum.',
    ],
]);

test('catalog hides pagination when 9 or fewer books match and paginates while preserving filters when more than 9 match', function () {
    $user = User::factory()->create();
    $genre = Genre::create(['name' => 'Teknologi']);
    $otherGenre = Genre::create(['name' => 'Komik']);

    for ($i = 1; $i <= 9; $i++) {
        Buku::create([
            'judul' => sprintf('Buku Ringan %02d', $i),
            'harga' => 60000,
            'deskripsi' => 'Panduan teknologi ringkas.',
            'genre_id' => $genre->id,
        ]);
    }

    $singlePage = $this->actingAs($user)->get(route('buku'));

    $singlePage->assertOk();
    $singlePage->assertDontSee('Pagination Navigation');
    $singlePage->assertSee('1–9');

    for ($i = 10; $i <= 12; $i++) {
        Buku::create([
            'judul' => sprintf('Buku Ringan %02d', $i),
            'harga' => 80000,
            'deskripsi' => 'Panduan teknologi lanjutan.',
            'genre_id' => $genre->id,
        ]);
    }

    Buku::create([
        'judul' => 'Komik Lucu',
        'harga' => 80000,
        'deskripsi' => 'Bukan buku teknologi.',
        'genre_id' => $otherGenre->id,
    ]);

    $page1 = $this->actingAs($user)->get(route('buku', [
        'q' => 'teknologi',
        'genre_id' => $genre->id,
        'harga_min' => 50000,
        'harga_max' => 100000,
    ]));

    $page1->assertOk();
    $page1->assertSee('Pagination Navigation');
    $page1->assertSee('1–9');
    $page1->assertSee('12');
    $page1->assertSee('Buku Ringan 12');
    $page1->assertDontSee('Buku Ringan 03');
    $page1->assertDontSee('Komik Lucu');
    $page1->assertSee('q=teknologi');
    $page1->assertSee('genre_id='.$genre->id);
    $page1->assertSee('harga_min=50000');
    $page1->assertSee('harga_max=100000');

    $page2 = $this->actingAs($user)->get(route('buku', [
        'q' => 'teknologi',
        'genre_id' => $genre->id,
        'harga_min' => 50000,
        'harga_max' => 100000,
        'page' => 2,
    ]));

    $page2->assertOk();
    $page2->assertSee('10–12');
    $page2->assertSee('Buku Ringan 03');
    $page2->assertSee('Buku Ringan 01');
    $page2->assertDontSee('Buku Ringan 12');
    $page2->assertSee('value="teknologi"', false);
    $page2->assertSee('value="50000"', false);
    $page2->assertSee('value="100000"', false);
});

test('catalog shows informative empty state with reset action when filters match no books', function () {
    $user = User::factory()->create();
    $genre = Genre::create(['name' => 'Fiksi']);

    Buku::create([
        'judul' => 'Laskar Pelangi',
        'harga' => 85000,
        'deskripsi' => 'Novel pendidikan.',
        'genre_id' => $genre->id,
    ]);

    $response = $this->actingAs($user)->get(route('buku', ['q' => 'tidak-akan-ketemu']));

    $response->assertOk();
    $response->assertSee('Tidak ada buku yang cocok');
    $response->assertSee('Reset Filter');
    $response->assertSee('0');
});
