<?php namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class Warehouse extends Model {
    use HasFactory;
    protected $fillable = ['name', 'location', 'is_active'];

    // علاقة واحد لمتعدد مع بنود المخزون
    public function stockItems() {
        return $this->hasMany(MedicineStockItem::class);
    }
}
