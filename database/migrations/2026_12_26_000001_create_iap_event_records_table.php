<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iap_event_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('purchase_id')->constrained('iap_purchases');
            $table->string('type');
            $table->json('purchase');
            $table->unsignedInteger('refunded_units')->nullable();
            $table->string('previous_product_id')->nullable();
            $table->dateTime('delivered_at')->nullable();
            $table->timestamps();

            $table->index(['purchase_id', 'delivered_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iap_event_records');
    }
};
