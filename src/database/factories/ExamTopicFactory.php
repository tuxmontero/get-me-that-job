<?php

namespace Database\Factories;

use App\Models\ExamTopic;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<ExamTopic> */
class ExamTopicFactory extends Factory
{
    protected $model = ExamTopic::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'slug' => Str::slug($name),
            'name' => ['es' => $name, 'en' => $name],
            'description' => ['es' => fake()->sentence(), 'en' => fake()->sentence()],
        ];
    }
}
