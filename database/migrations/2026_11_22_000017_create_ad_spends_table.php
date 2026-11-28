<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ad_spends', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('source_page');
            $table->decimal('amount_bdt', 10, 2);
            $table->timestamps();

            $table->unique(['date', 'source_page']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_spends');
    }
};
