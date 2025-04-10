<?php namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalesInvoiceItem extends Model {
    use HasFactory;
    protected $fillable = [
        'sales_invoice_id', 'medicine_id', 'medicine_stock_item_id',
        'quantity', 'unit_price', 'line_total',
    ];
    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'line_total' => 'decimal:2',
    ];

    // العلاقات
    public function salesInvoice(): BelongsTo { return $this->belongsTo(SalesInvoice::class); }
    public function medicine(): BelongsTo { return $this->belongsTo(Medicine::class); }
    public function medicineStockItem(): BelongsTo { return $this->belongsTo(MedicineStockItem::class); } // <-- العلاقة المهمة

    public function salesReturnItems(): HasMany { return $this->hasMany(SalesReturnItem::class); }
}