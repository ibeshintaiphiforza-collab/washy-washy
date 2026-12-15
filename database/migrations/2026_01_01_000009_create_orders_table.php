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
            $table->foreignId('outlet_id')->constrained('outlets')->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('invoice_no')->unique();
            $table->dateTime('order_date');
            $table->dateTime('estimated_done_at');
            $table->boolean('express_flag')->default(false);
            $table->enum('status', [
                'diterima', 'dicuci', 'disetrika', 'siap_diambil', 'diambil', 'dibatalkan',
            ])->default('diterima');
            $table->enum('payment_status', ['belum_bayar', 'sebagian', 'lunas'])->default('belum_bayar');
            $table->decimal('subtotal', 14, 2);
            $table->decimal('discount_amount', 14, 2)->default(0);
            $table->decimal('discount_percent', 5, 2)->default(0);
            $table->decimal('tax_amount', 14, 2)->default(0);
            $table->decimal('total', 14, 2);
            $table->decimal('paid_amount', 14, 2)->default(0);
            $table->decimal('change_amount', 14, 2)->default(0);
            $table->text('notes')->nullable();
            $table->text('internal_notes')->nullable();
            $table->dateTime('picked_up_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index('payment_status');
            $table->index('order_date');
            $table->index('customer_id');
            $table->index('estimated_done_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
