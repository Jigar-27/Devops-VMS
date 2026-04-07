<?php

namespace Database\Factories;

use App\Models\Building;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class BuildingFactory extends Factory
{
    protected $model = Building::class;

    public function definition(): array
    {
        return [
            'name' => 'Building ' . $this->faker->numberBetween(1, 10),
            'created_by' => User::factory(),
            'updated_by' => User::factory(),
        ];
    }
}