<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Visit;
use App\Models\Visitor;
use App\Models\Qr;
use App\Models\User;

class VisitFactory extends Factory
{
    protected $model = Visit::class;

    public function definition(): array
    {
        return [
            'visitor_id' => Visitor::factory(),
            'qr_id' => Qr::factory(),
            'created_by' => User::factory(), // ✅ required
        ];
    }
}