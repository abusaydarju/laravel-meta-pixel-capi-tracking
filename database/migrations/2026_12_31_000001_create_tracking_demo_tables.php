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
            $table->string('sku');
            $table->string('name');
            $table->string('category');
            $table->decimal('price', 10, 2);
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('customer_email');
            $table->string('customer_phone');
            $table->json('items');
            $table->decimal('total', 10, 2);
            $table->timestamps();
        });

        Schema::create('tracking_event_logs', function (Blueprint $table) {
            $table->id();
            $table->string('event_name');
            $table->uuid('event_id')->index();
            $table->string('source'); // browser | server
            $table->string('status'); // fired | simulated | sent | queued | failed
            $table->json('payload');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tracking_event_logs');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('products');
    }
};
