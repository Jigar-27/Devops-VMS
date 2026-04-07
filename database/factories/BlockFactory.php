<?php

namespace Database\Factories;

use App\Models\Block;
use App\Models\Building;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class BlockFactory extends Factory
{
    protected $model = Block::class;

    public function definition(): array
    {
        return [
            'name' => 'Block ' . $this->faker->numberBetween(1, 20),
            'building_id' => Building::factory(),
            'created_by' => User::factory(),
            'updated_by' => User::factory(),
        ];
    }
}