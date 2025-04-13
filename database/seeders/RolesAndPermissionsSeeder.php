<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar; // <-- لاستخدامه لتنظيف الكاش

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // إعادة تعيين الأدوار والصلاحيات المخزنة مؤقتاً (cache)
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // --- تعريف الصلاحيات ---
        // (استخدم صيغة فعل-اسم مثل view-reports, manage-users)

        // المستخدمين والأدوار
        Permission::create(['name' => 'manage users']); // CRUD للمستخدمين والأدوار

        // لوحة التحكم والإعدادات (مثال)
        Permission::create(['name' => 'view dashboard']);
        Permission::create(['name' => 'manage settings']); // مثال لإدارة الإعدادات العامة

        // الأدوية
        Permission::create(['name' => 'view medicines']);
        Permission::create(['name' => 'create medicines']);
        Permission::create(['name' => 'edit medicines']);
        Permission::create(['name' => 'delete medicines']); // صلاحية الحذف (تُمنح بحذر)

        // الموردين
        Permission::create(['name' => 'view suppliers']);
        Permission::create(['name' => 'create suppliers']);
        Permission::create(['name' => 'edit suppliers']);
        Permission::create(['name' => 'delete suppliers']);

        // العملاء
        Permission::create(['name' => 'view customers']);
        Permission::create(['name' => 'create customers']);
        Permission::create(['name' => 'edit customers']);
        Permission::create(['name' => 'delete customers']);

        // المخازن
        Permission::create(['name' => 'view warehouses']);
        Permission::create(['name' => 'create warehouses']);
        Permission::create(['name' => 'edit warehouses']);
        // Permission::create(['name' => 'delete warehouses']); // لا نستخدم الحذف للمخازن حالياً

        // إدخال المخزون
        Permission::create(['name' => 'view stock entries']);
        Permission::create(['name' => 'create stock entry']);

        // فواتير المبيعات
        Permission::create(['name' => 'view sales invoices']);
        Permission::create(['name' => 'create sales invoice']);

        // مرتجعات المبيعات
        Permission::create(['name' => 'view sales returns']);
        Permission::create(['name' => 'create sales return']);

        // التقارير
        Permission::create(['name' => 'view inventory reports']);
        Permission::create(['name' => 'view sales reports']);
        // Permission::create(['name' => 'view financial reports']); // يمكنك إضافة صلاحيات أكثر تفصيلاً للتقارير


        // --- تعريف الأدوار ---
        $adminRole = Role::create(['name' => 'Admin']); // المدير العام
        $pharmacistRole = Role::create(['name' => 'Pharmacist']); // الصيدلي/البائع
        $stockKeeperRole = Role::create(['name' => 'Stock Keeper']); // أمين المخزن

        // --- تعيين الصلاحيات للأدوار ---

        // المدير (Admin) - يحصل على كل الصلاحيات
        $adminRole->givePermissionTo(Permission::all());

        // الصيدلي (Pharmacist)
        $pharmacistRole->givePermissionTo([
            'view dashboard',
            'view medicines', 'create medicines', 'edit medicines', // قد لا يحتاج للحذف
            'view suppliers', // عرض فقط
            'view customers', 'create customers', 'edit customers',
            'view warehouses', // عرض فقط
            'view stock entries', // عرض فقط
            'view sales invoices', 'create sales invoice',
            'view sales returns', 'create sales return',
            'view inventory reports', 'view sales reports',
        ]);

        // أمين المخزن (Stock Keeper)
        $stockKeeperRole->givePermissionTo([
            'view dashboard',
            'view medicines', // عرض فقط
            'view suppliers', 'create suppliers', 'edit suppliers',
            // 'view customers', // قد لا يحتاج لرؤية العملاء
            'view warehouses', 'create warehouses', 'edit warehouses',
            'view stock entries', 'create stock entry',
            'view inventory reports',
            // قد لا يحتاج لرؤية المبيعات/المرتجعات
        ]);


        // --- (اختياري) تعيين دور افتراضي لمستخدم موجود ---
        // يمكنك البحث عن مستخدم موجود وتعيين دور له هنا
        // $user = \App\Models\User::find(1); // أو findByEmail
        // if ($user) {
        //     $user->assignRole('Admin');
        // }
    }
}