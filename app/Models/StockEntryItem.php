<?php namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockEntryItem extends Model {
    use HasFactory;
    protected $fillable = [
        'stock_entry_id',
        'medicine_id',
        'batch_number',
        'expiry_date',
        'quantity',
        'cost_price',
        'selling_price',
    ];
    protected $casts = [
        'expiry_date' => 'date',
        'cost_price' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'quantity' => 'integer',
    ];
    // العلاقات
    public function stockEntry(): BelongsTo { return $this->belongsTo(StockEntry::class); }
    public function medicine(): BelongsTo { return $this->belongsTo(Medicine::class); }
}