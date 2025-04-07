<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Faker\Factory as Faker;
use Illuminate\Support\Facades\DB;


class MedicinesTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run()
    {
        $faker = Faker::create();

        // إنشاء 50 دواءً عشوائيًا
        for ($i = 0; $i < 50; $i++) {
            DB::table('medicines')->insert([
                'trade_name' => $faker->unique()->word . 'tabs', // اسم تجاري مميز (مثال: "Acetaminophentabs")
                'scientific_name' => $faker->optional(0.7)->word . ' ' . $faker->optional(0.7)->word, // 70% احتمالية وجود اسم علمي
                'manufacturer' => $faker->company, // اسم شركة مصنعة عشوائي
                'description' => $faker->optional(0.5)->text(200), // وصف عشوائي (50% احتمالية وجوده)
                'requires_prescription' => $faker->boolean(70), // 70% احتمالية أن يتطلب وصفة طبية
                'created_at' => now(),
            ]);
        }
    }
}
