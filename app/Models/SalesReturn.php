<?php namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalesReturn extends Model {
    use HasFactory;
    protected $fillable = [
        'return_number', 'return_date', 'original_sales_invoice_id', 'customer_id',
        'warehouse_id', 'reason', 'total_credit_amount', 'notes', 'created_by',
    ];
    protected $casts = [
        'return_date' => 'date',
        'total_credit_amount' => 'decimal:2',
    ];

    // العلاقات
    public function original_sales_invoice(): BelongsTo { return $this->belongsTo(SalesInvoice::class, 'original_sales_invoice_id'); }
    // public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function items(): HasMany { return $this->hasMany(SalesReturnItem::class); }

    // توليد رقم الإرجاع
    protected static function boot() {
        parent::boot();
        static::creating(function ($return) {
            $latestReturn = static::latest('id')->first();
            $nextId = $latestReturn ? $latestReturn->id + 1 : 1;
            $return->return_number = 'RTN-' . str_pad($nextId, 6, '0', STR_PAD_LEFT) . '-' . date('Y');
        });
    }
}