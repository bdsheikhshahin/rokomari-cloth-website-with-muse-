<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('category_id')->index();
            $table->unsignedBigInteger('lot_id')->nullable()->index();
            $table->string('lot_no');
            $table->string('code');
            $table->decimal('price', 10, 2);
            $table->decimal('cost_price', 10, 2)->default(0);
            $table->integer('stock_quantity')->default(1);
            $table->tinyInteger('is_multi_stock')->default(0);
            $table->string('image_path')->nullable();
            $table->enum('status', ['available', 'sold', 'hidden'])->default('available');
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['category_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
