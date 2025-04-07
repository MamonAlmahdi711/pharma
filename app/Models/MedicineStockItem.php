<?php namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class MedicineStockItem extends Model {
    use HasFactory;
    protected $fillable = [
        'medicine_id',
        'warehouse_id',
        'batch_number',
        'expiry_date',
        'quantity',
        'cost_price',
        'selling_price',
    ];

    // تحديد أنواع البيانات لتحويلها تلقائياً
    protected $casts = [
        'expiry_date' => 'date',
        'cost_price' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'quantity' => 'integer',
    ];

    // علاقة انتماء للدواء
    public function medicine() {
        return $this->belongsTo(Medicine::class);
    }

    // علاقة انتماء للمخزن
    public function warehouse() {
        return $this->belongsTo(Warehouse::class);
    }
}
