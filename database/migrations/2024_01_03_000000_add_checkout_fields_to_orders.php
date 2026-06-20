<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // افزودن آدرس تحویل
            if (!Schema::hasColumn('orders', 'shipping_address')) {
                $table->text('shipping_address')->nullable()->after('address_id');
            }

            // افزودن روش پرداخت
            if (!Schema::hasColumn('orders', 'payment_method')) {
                $table->enum('payment_method', [
                    'credit_card',
                    'bank_transfer',
                    'cash_on_delivery'
                ])->default('cash_on_delivery')->after('shipping_address');
            }

            // افزودن یادداشت‌های سفارش
            if (!Schema::hasColumn('orders', 'notes')) {
                $table->text('notes')->nullable()->after('payment_method');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['shipping_address', 'payment_method', 'notes']);
        });
    }
};
