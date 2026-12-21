<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->uuid('submission_token')
                ->nullable()
                ->unique();

            $table->string('submission_hash', 64)
                ->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropUnique(['submission_token']);

            $table->dropColumn([
                'submission_token',
                'submission_hash',
            ]);
        });
    }
};

