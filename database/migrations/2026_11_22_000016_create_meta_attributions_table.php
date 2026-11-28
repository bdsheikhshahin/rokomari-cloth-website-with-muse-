<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meta_attributions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id')->nullable()->index();
            $table->string('source_page')->nullable();
            $table->json('attribution')->nullable();
            $table->json('event_payload')->nullable();
            $table->string('capi_status')->default('pending');
            $table->integer('attempts')->default(0);
            $table->integer('http_code')->default(0);
            $table->string('message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meta_attributions');
    }
};
