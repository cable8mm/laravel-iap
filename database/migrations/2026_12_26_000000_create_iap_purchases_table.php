<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iap_purchases', function (Blueprint $table): void {
            $table->id();
            $table->nullableMorphs('customer');
            $table->string('store');
            $table->string('environment');
            $table->string('product_id');
            $table->string('product_type');
            $table->string('status');
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('refunded_quantity')->default(0);
            $table->boolean('finished')->default(false);
            $table->dateTime('purchased_at');
            $table->dateTime('expires_at')->nullable();
            $table->boolean('auto_renews')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iap_purchases');
    }
};
