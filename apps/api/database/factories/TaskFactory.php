<?php

namespace Database\Factories;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\TaskType;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'title' => rtrim(fake()->sentence(fake()->numberBetween(3, 7)), '.'),
            'description' => fake()->optional()->paragraph(),
            'type' => fake()->randomElement(TaskType::cases()),
            'status' => TaskStatus::Todo,
            'priority' => fake()->randomElement(TaskPriority::cases()),
            'story_points' => fake()->randomElement([1, 2, 3, 5, 8, null]),
            'due_date' => fake()->optional()->dateTimeBetween('now', '+6 weeks')?->format('Y-m-d'),
        ];
    }

    public function status(TaskStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }

    public function bug(): static
    {
        return $this->state(fn () => ['type' => TaskType::Bug]);
    }
}
