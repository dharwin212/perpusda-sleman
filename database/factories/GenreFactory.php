<?php

namespace Database\Factories;

use App\Models\Genre;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Genre>
 */
class GenreFactory extends Factory
{
    /**
     * Sequence counter to keep generated genre names distinct within batches.
     */
    protected static int $sequence = 0;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $genres = [
            'Fiksi',
            'Nonfiksi',
            'Sejarah',
            'Sains & Teknologi',
            'Biografi',
            'Sastra',
            'Pendidikan',
            'Pengembangan Diri',
            'Fantasi',
            'Misteri',
        ];

        do {
            $index = self::$sequence++;
            $baseName = $genres[$index % count($genres)];
            $round = intdiv($index, count($genres));
            $name = $round === 0 ? $baseName : "{$baseName} ".($round + 1);
        } while (Genre::query()->where('name', $name)->exists());

        return [
            'name' => $name,
        ];
    }
}
