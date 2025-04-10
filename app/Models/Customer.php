<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany; // لاستيراد HasMany
use Illuminate\Database\Eloquent\Relations\BelongsTo; // لاستيراد BelongsTo


class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'phone',
        'email',
        'address',
        'customer_type',
        'notes',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // علاقات مع الفواتير والمرتجعات (أضفها عند الحاجة)
    public function salesInvoices(): HasMany
    {
        return $this->hasMany(SalesInvoice::class);
    }

    public function salesReturns(): HasMany
    {
        // نفترض أن جدول sales_returns يحتوي على customer_id
        return $this->hasMany(SalesReturn::class);
    }

    // علاقة بمن أنشأ العميل (اختياري)
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}