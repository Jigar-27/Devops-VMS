<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('visitor_passes', function (Blueprint $table) {
            $table->id();

            // ❌ NO after() in create table
            $table->foreignId('visit_id')
                  ->constrained('visits')
                  ->cascadeOnDelete();

            $table->string('pass_number')->unique();
            $table->timestamp('issued_at')->nullable();

            $table->foreignId('issued_by')
                  ->nullable()
                  ->constrained('users');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visitor_passes');
    }
};
