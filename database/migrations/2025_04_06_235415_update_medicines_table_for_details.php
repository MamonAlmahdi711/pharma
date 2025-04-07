<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            // إضافة الأعمدة الجديدة بعد عمود 'description' مثلاً
            $table->after('description', function ($table) {
                $table->foreignId('category_id')->nullable()->constrained('medicine_categories')->onDelete('set null');
                $table->foreignId('unit_id')->nullable()->constrained('medicine_units')->onDelete('set null');
                $table->string('strength')->nullable();
                $table->text('storage_conditions')->nullable();
                $table->string('barcode')->nullable()->unique();
                $table->integer('low_stock_threshold')->nullable()->default(10);
            });
            // إضافة عمود الحالة بعد عمود 'requires_prescription'
            $table->after('requires_prescription', function ($table) {
                $table->boolean('is_active')->default(true);
            });
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
            $table->dropForeign(['unit_id']);
            $table->dropColumn(['category_id', 'unit_id', 'strength', 'storage_conditions', 'barcode', 'low_stock_threshold', 'is_active']);
        });
    }
};
