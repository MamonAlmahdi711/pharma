<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Medicine extends Model
{
    use HasFactory;

    protected $fillable = [
        'trade_name',
        'scientific_name',
        'manufacturer',
        'description',
        'requires_prescription',
        // --> الحقول الجديدة <--
        'category_id',
        'unit_id',
        'strength',
        'storage_conditions',
        'barcode',
        'low_stock_threshold',
        'is_active',
        // ---------------------
    ];

    protected $casts = [
        'requires_prescription' => 'boolean',
        'is_active' => 'boolean',
        'low_stock_threshold' => 'integer',
    ];

    // -->> العلاقات الجديدة <<--

    // علاقة انتماء للتصنيف
    public function category()
    {
        return $this->belongsTo(MedicineCategory::class);
    }

    // علاقة انتماء للوحدة
    public function unit()
    {
        return $this->belongsTo(MedicineUnit::class);
    }

    // علاقة واحد لمتعدد مع بنود المخزون
    public function stockItems()
    {
        return $this->hasMany(MedicineStockItem::class);
    }
    // ---------------------------

    // --- دالة مساعدة لحساب إجمالي المخزون (اختياري) ---
    public function getTotalStockAttribute()
    {
        // يحسب مجموع الكميات من كل بنود المخزون النشطة لهذا الدواء
        // يجب تحسين هذا لاحقاً ليشمل المخازن النشطة فقط إذا لزم الأمر
        return $this->stockItems()->sum('quantity');
    }
    // ---------------------------------------------
}
