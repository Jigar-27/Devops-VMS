<?php

namespace Database\Factories;

use App\Models\Floor;
use App\Models\Block;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class FloorFactory extends Factory
{
    protected $model = Floor::class;

    public function definition(): array
    {
        return [
            'name' => 'Floor ' . $this->faker->numberBetween(1, 20),
            'block_id' => Block::factory(),
            'created_by' => User::factory(),
            'updated_by' => User::factory(),
        ];
    }
}