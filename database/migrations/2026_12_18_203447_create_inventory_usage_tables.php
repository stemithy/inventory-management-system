
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_usages', function (Blueprint $table) {
            $table->id();

            $table->date('usage_date')->index();

            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->uuid('submission_token')->unique();

            $table->text('notes')->nullable();

            $table->timestamps();
        });

        Schema::create('inventory_usage_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('inventory_usage_id')
                ->constrained('inventory_usages')
                ->restrictOnDelete();

            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete();

            $table->unsignedInteger('quantity');

            $table->unique([
                'inventory_usage_id',
                'product_id'
            ]);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_usage_items');
        Schema::dropIfExists('inventory_usages');
    }
};
