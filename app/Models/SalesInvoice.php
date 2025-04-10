<?php namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalesInvoice extends Model {
    use HasFactory;
    protected $fillable = [
        'invoice_number', 'invoice_date', 'customer_id', 'warehouse_id',
        'subtotal', 'discount_amount', 'tax_amount', 'grand_total',
        'notes', 'created_by',
    ];
    protected $casts = [
        'invoice_date' => 'date',
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'grand_total' => 'decimal:2',
    ];

    // العلاقات
    // public function customer(): BelongsTo { return $this->belongsTo(Customer::class); } // عند إنشاء نموذج Customer
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function items(): HasMany { return $this->hasMany(SalesInvoiceItem::class); }




    // يمكن إضافة دالة لتوليد رقم الفاتورة هنا إذا أردت
    protected static function boot() {
        parent::boot();
        static::creating(function ($invoice) {
            // مثال بسيط جداً لتوليد رقم فاتورة فريد (يجب تحسينه للبيئة الإنتاجية)
            $latestInvoice = static::latest('id')->first();
            $nextId = $latestInvoice ? $latestInvoice->id + 1 : 1;
            $invoice->invoice_number = 'INV-' . str_pad($nextId, 6, '0', STR_PAD_LEFT) . '-' . date('Y');
        });
    }
}