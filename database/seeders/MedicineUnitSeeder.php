<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class MedicineUnitSeeder extends Seeder
{
    public function run(): void
    {
        $units = [
            ['name' => 'أقراص', 'abbreviation' => 'TAB'],         // Tablet
            ['name' => 'كبسولات', 'abbreviation' => 'CAP'],       // Capsule
            ['name' => 'شراب', 'abbreviation' => 'SYP'],          // Syrup
            ['name' => 'حقن', 'abbreviation' => 'INJ'],           // Injection
            ['name' => 'مرهم', 'abbreviation' => 'OINT'],         // Ointment
            ['name' => 'جل', 'abbreviation' => 'GEL'],            // Gel
            ['name' => 'قطرات للعين', 'abbreviation' => 'ED'],    // Eye Drops
            ['name' => 'قطرات للأنف', 'abbreviation' => 'ND'],    // Nasal Drops
            ['name' => 'بخاخ للأنف', 'abbreviation' => 'NS'],     // Nasal Spray
            ['name' => 'بخاخ للفم', 'abbreviation' => 'OR-SPR'],  // Oral Spray
            ['name' => 'لبوس شرجي', 'abbreviation' => 'SUPP'],    // Suppository
            ['name' => 'لبوس مهبلي', 'abbreviation' => 'VAG-SUPP'],// Vaginal Suppository
            ['name' => 'محلول', 'abbreviation' => 'SOL'],         // Solution
            ['name' => 'مسحوق', 'abbreviation' => 'POW'],         // Powder
            ['name' => 'كريم', 'abbreviation' => 'CRM'],          // Cream
            ['name' => 'لاصقة جلدية', 'abbreviation' => 'PATCH'], // Patch
            ['name' => 'رغوة', 'abbreviation' => 'FOAM'],         // Foam
            ['name' => 'محلول للعين', 'abbreviation' => 'EYE SOL'], // Eye Solution
            ['name' => 'محلول للأذن', 'abbreviation' => 'EAR SOL'], // Ear Solution
            ['name' => 'معلق', 'abbreviation' => 'SUSP'],         // Suspension
            ['name' => 'شريط فموي', 'abbreviation' => 'ORAL STRIP'], // Oral Strip
            ['name' => 'محلول وريدي', 'abbreviation' => 'IV SOL'], // Intravenous Solution
            ['name' => 'محلول عضلي', 'abbreviation' => 'IM SOL'], // Intramuscular Solution
            ['name' => 'بودرة للحقن', 'abbreviation' => 'INJ POW'], // Injection Powder
            ['name' => 'مضغوطات', 'abbreviation' => 'CHEW TAB'],  // Chewable Tablets
            ['name' => 'أقراص تحت اللسان', 'abbreviation' => 'SL TAB'], // Sublingual
            ['name' => 'أقراص فوارة', 'abbreviation' => 'EFF TAB'], // Effervescent
        ];

        foreach ($units as $unit) {
            DB::table('medicine_units')->updateOrInsert(
                ['name' => $unit['name']],
                [
                    'abbreviation' => $unit['abbreviation'],
                    'created_at' => Carbon::now(),
                ]
            );
        }
    }
}
