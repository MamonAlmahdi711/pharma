<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'contact_person',
        'email',
        'phone',
        'address',
        'vat_number',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // يمكن إضافة علاقات هنا لاحقاً، مثل علاقة مع فواتير الشراء
    // public function purchaseInvoices()
    // {
    //     return $this->hasMany(PurchaseInvoice::class);
    // }

}