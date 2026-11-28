<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id')->index();
            $table->string('session_token');
            $table->integer('quantity')->default(1);
            $table->dateTime('expires_at');
            $table->timestamps();

            $table->unique(['product_id', 'session_token']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
