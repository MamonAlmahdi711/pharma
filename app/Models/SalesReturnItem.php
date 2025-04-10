<?php namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesReturnItem extends Model {
    use HasFactory;
    protected $fillable = [
        'sales_return_id', 'sales_invoice_item_id', 'medicine_id',
        'medicine_stock_item_id', 'quantity', 'unit_price', 'line_total',
    ];
    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'line_total' => 'decimal:2',
    ];

    // العلاقات
    public function salesReturn(): BelongsTo { return $this->belongsTo(SalesReturn::class); }
    public function original_sales_invoice_item(): BelongsTo { return $this->belongsTo(SalesInvoiceItem::class, 'sales_invoice_item_id'); }
    public function medicine(): BelongsTo { return $this->belongsTo(Medicine::class); }
    public function medicine_stock_item(): BelongsTo { return $this->belongsTo(MedicineStockItem::class); }
}