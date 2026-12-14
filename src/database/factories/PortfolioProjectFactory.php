<?php

namespace Database\Factories;

use App\Enums\PortfolioProjectStatus;
use App\Models\PortfolioProject;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PortfolioProject> */
class PortfolioProjectFactory extends Factory
{
    protected $model = PortfolioProject::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(3),
            'description' => fake()->paragraph(),
            'repo_url' => 'https://github.com/example/project',
            'status' => PortfolioProjectStatus::Published,
        ];
    }
}
