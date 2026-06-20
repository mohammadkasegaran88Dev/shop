<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * افزودن فیلدهای ردیابی موجودی به جدول products
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // اگر فیلد track_quantity وجود ندارد
            if (!Schema::hasColumn('products', 'track_quantity')) {
                $table->boolean('track_quantity')->default(true)->comment('آیا موجودی این محصول ردیابی شود؟');
            }

            // اگر فیلد low_stock_alert وجود ندارد
            if (!Schema::hasColumn('products', 'low_stock_alert')) {
                $table->integer('low_stock_alert')->default(10)->comment('هشدار موجودی کم');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['track_quantity', 'low_stock_alert']);
        });
    }
};
