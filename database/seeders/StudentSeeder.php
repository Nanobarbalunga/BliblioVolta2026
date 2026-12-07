<?php

namespace Database\Seeders;

use App\Models\Student;
use Faker\Factory;
use Illuminate\Database\Seeder;

class StudentSeeder extends Seeder
{
    public function run(): void
    {
        $faker = Factory::create('it_IT');
        $faker->seed(2026);

        foreach (['1A', '1B', '2A', '2B', '3A'] as $schoolClass) {
            for ($index = 0; $index < 4; $index++) {
                Student::query()->firstOrCreate([
                    'first_name' => $faker->firstName(),
                    'last_name' => $faker->unique()->lastName(),
                    'school_class' => $schoolClass,
                ]);
            }
        }
    }
}
