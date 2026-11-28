<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('code_prefix', 20);
            $table->enum('mode', ['live', 'shop'])->default('live');
            $table->tinyInteger('status')->default(1);
            $table->tinyInteger('advance_delivery_required')->default(0);
            $table->string('messenger_url')->nullable();
            $table->string('whatsapp_number')->nullable();
            $table->string('help_order_title')->nullable();
            $table->string('help_order_video')->nullable();
            $table->string('help_product_title')->nullable();
            $table->string('help_product_video')->nullable();
            $table->text('help_product_text')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
