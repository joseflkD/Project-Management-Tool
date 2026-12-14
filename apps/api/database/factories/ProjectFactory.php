<?php

namespace Database\Factories;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->catchPhrase();

        return [
            'name' => $name,
            // Letters first, as real keys must start with a letter.
            'key' => Str::upper(fake()->lexify('??')).fake()->unique()->numberBetween(10, 9999),
            'description' => fake()->sentence(12),
            'status' => ProjectStatus::Active,
            'owner_id' => User::factory(),
            'start_date' => now()->subWeeks(fake()->numberBetween(1, 8))->toDateString(),
            'due_date' => now()->addWeeks(fake()->numberBetween(2, 16))->toDateString(),
        ];
    }
}
