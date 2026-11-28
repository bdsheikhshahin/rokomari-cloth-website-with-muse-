<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('customer_name');
            $table->string('phone');
            $table->string('customer_facebook')->nullable();
            $table->enum('order_source', ['website', 'messenger', 'staff_assisted'])->default('website');
            $table->unsignedBigInteger('staff_user_id')->nullable()->index();
            $table->text('messenger_raw_text')->nullable();
            $table->string('messenger_screenshot_path')->nullable();
            $table->text('address');
            $table->string('delivery_area')->nullable();
            $table->string('order_key')->unique();
            $table->text('note')->nullable();
            $table->decimal('subtotal', 10, 2);
            $table->decimal('delivery_charge', 10, 2);
            $table->decimal('manual_adjustment', 10, 2)->default(0);
            $table->string('adjustment_note')->nullable();
            $table->decimal('total', 10, 2);
            $table->tinyInteger('advance_payment_required')->default(0);
            $table->enum('advance_payment_status', ['not_required', 'pending', 'verified'])->default('not_required');
            $table->string('advance_payment_last4', 4)->nullable();
            $table->timestamp('advance_payment_submitted_at')->nullable();
            $table->string('steadfast_consignment_id')->nullable();
            $table->string('steadfast_tracking_code')->nullable();
            $table->string('steadfast_status')->nullable();
            $table->string('steadfast_invoice')->nullable();
            $table->timestamp('steadfast_booked_at')->nullable();
            $table->text('steadfast_last_error')->nullable();
            $table->unsignedBigInteger('steadfast_account_id')->nullable()->index();
            $table->string('steadfast_account_name')->nullable();
            $table->string('courier_type')->default('');
            $table->string('courier_status')->default('');
            $table->timestamp('courier_booked_at')->nullable();
            $table->enum('status', ['pending', 'confirmed', 'cancelled', 'archived', 'merged'])->default('pending');
            $table->unsignedBigInteger('merged_into_id')->nullable()->index();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
