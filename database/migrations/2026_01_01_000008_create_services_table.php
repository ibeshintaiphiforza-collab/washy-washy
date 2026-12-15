<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_category_id')->constrained('service_categories')->cascadeOnDelete();
            $table->string('name');
            $table->enum('unit', ['kg', 'pcs'])->default('kg');
            $table->decimal('price', 12, 2);
            $table->decimal('express_price', 12, 2)->nullable();
            $table->integer('duration_hours')->default(48);
            $table->integer('express_duration_hours')->nullable();
            $table->boolean('is_express_available')->default(false);
            $table->decimal('min_qty', 8, 2)->default(1);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['service_category_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
