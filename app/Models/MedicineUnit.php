<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class MedicineUnit extends Model {
    use HasFactory;
    protected $fillable = ['name', 'abbreviation'];

    // علاقة واحد لمتعدد مع الأدوية
    public function medicines() {
        return $this->hasMany(Medicine::class);
    }
}
