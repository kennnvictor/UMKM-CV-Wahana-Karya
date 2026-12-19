<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('name', 180);
            $table->string('brand', 120)->nullable();
            $table->string('sku', 100)->nullable()->unique();
            $table->unsignedBigInteger('price')->nullable();
            $table->unsignedInteger('stock')->nullable();
            $table->string('stock_status', 120)->nullable();
            $table->string('tkdn_status', 160)->nullable();
            $table->text('image')->nullable();
            $table->string('short_desc', 500)->nullable();
            $table->longText('description')->nullable();
            $table->json('specifications')->nullable();
            $table->json('features')->nullable();
            $table->json('tags')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['is_active', 'category_id']);
            $table->index('name');
            $table->index('brand');
            $table->index('price');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
