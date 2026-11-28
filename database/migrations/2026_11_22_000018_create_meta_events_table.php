<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meta_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_name');
            $table->string('event_id')->unique();
            $table->unsignedBigInteger('order_id')->nullable()->index();
            $table->json('payload')->nullable();
            $table->string('status')->default('queued');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meta_events');
    }
};
