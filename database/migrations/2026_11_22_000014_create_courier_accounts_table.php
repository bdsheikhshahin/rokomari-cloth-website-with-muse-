<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courier_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->enum('provider', ['steadfast', 'sundarban', 'pathao', 'redx'])->default('steadfast');
            $table->text('api_key')->nullable();
            $table->text('secret_key')->nullable();
            $table->string('base_url')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courier_accounts');
    }
};
