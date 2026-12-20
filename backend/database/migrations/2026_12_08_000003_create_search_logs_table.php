<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('search_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('query', 200);
            $table->string('category_filter', 80)->default('all');
            $table->unsignedInteger('results_count');
            $table->timestamps();
            $table->index(['created_at', 'category_filter']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_logs');
    }
};
