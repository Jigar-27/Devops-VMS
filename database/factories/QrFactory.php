<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use App\Models\Qr;

class QrFactory extends Factory
{
    protected $model = Qr::class;

    public function definition(): array
    {
        return [
            'qr_token' => (string) Str::uuid(),
        ];
    }
}