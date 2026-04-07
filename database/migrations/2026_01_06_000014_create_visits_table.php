<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('visits', function (Blueprint $table) {
            $table->id();

            $table->foreignId('qr_id')
                ->nullable()
                ->constrained('qrs')
                ->nullOnDelete();

            $table->foreignId('visitor_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->unsignedSmallInteger('visitor_count')->default(1);

            $table->foreignId('official_id')
                ->nullable()
                ->constrained()
                ->cascadeOnDelete();

            $table->string('department')->nullable();
            $table->string('floor')->nullable();
            $table->string('block')->nullable();
            $table->string('building')->nullable();

            $table->foreignId('created_by')
                ->constrained('users');

            $table->foreignId('photo_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->foreignId('document_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->string('document_number')->nullable();

            $table->foreignId('vehicle_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->date('visit_date');
            $table->string('purpose');

            $table->boolean('approved')->default(false);
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users');

            $table->boolean('allowed')->default(false);
            $table->timestamp('allowed_at')->nullable();
            $table->foreignId('allowed_by')
                ->nullable()
                ->constrained('users');

            $table->timestamps();
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('visits');
    }
};
