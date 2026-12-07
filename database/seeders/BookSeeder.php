<?php

namespace Database\Seeders;

use App\Models\Book;
use Faker\Factory;
use Illuminate\Database\Seeder;

class BookSeeder extends Seeder
{
    public function run(): void
    {
        $faker = Factory::create('it_IT');
        $faker->seed(2026);

        $authors = [];
        for ($index = 0; $index < 8; $index++) {
            $authors[] = $faker->unique()->name();
        }

        for ($index = 0; $index < 48; $index++) {
            $random = random_int(10,36);
            $identity = [
                // 'title' => rtrim($faker->unique()->sentence(4, false), '.'),
                'title' => rtrim($faker->unique()->realText($random ), '.'),
                'author' => $faker->randomElement($authors),
            ];
            $data = [
                'genre' => $faker->randomElement(['Romanzo', 'Giallo', 'Fantasy', 'Saggio', 'Avventura']),
                'publication_year' => $faker->numberBetween(1950, 2025),
                'total_copies' => $faker->numberBetween(0, 12),
            ];

            Book::withTrashed()->firstOrCreate($identity, $data);
        }
    }
}
