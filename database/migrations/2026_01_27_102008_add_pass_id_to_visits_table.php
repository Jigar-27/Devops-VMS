<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::table('visits', function (Blueprint $table) {
            $table->unsignedBigInteger('pass_id')->nullable()->after('qr_id');

            $table->foreign('pass_id')
                  ->references('id')
                  ->on('visitor_passes')
                  ->nullOnDelete();
        });
    }

    public function down()
    {
        Schema::table('visits', function (Blueprint $table) {
            $table->dropForeign(['pass_id']);
            $table->dropColumn('pass_id');
        });
    }
};
