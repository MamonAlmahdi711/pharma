<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Spatie\Permission\Models\Role;       // <-- نموذج الدور
use Spatie\Permission\Models\Permission; // <-- نموذج الصلاحية
use Illuminate\Support\Facades\DB;      // <-- لاستخدام Transaction
use Illuminate\Validation\Rule;
use Spatie\Permission\PermissionRegistrar;

// <-- لاستخدام Rule

class RoleController extends Controller
{
    /**
     * عرض قائمة بكل الأدوار.
     */
    public function index()
    {
        $this->authorize('manage users');

        // جلب الأدوار مع عدد الصلاحيات المرتبطة بها (اختياري)
        // لا نستخدم pagination هنا لأن عدد الأدوار عادة قليل
        $roles = Role::withCount('permissions')->latest('id')->get();

        return Inertia::render('Roles/Index', [
            'roles' => $roles,
        ]);
    }

    /**
     * عرض فورم إنشاء دور جديد.
     */
    public function create()
    {
        $this->authorize('manage users');

        // جلب كل الصلاحيات وتجميعها وترجمتها
        $permissions = $this->getGroupedPermissionsWithTranslation();

        return Inertia::render('Roles/Create', [
            'permissions' => $permissions,
        ]);
    }

    /**
     * تخزين دور جديد في قاعدة البيانات.
     */
    public function store(Request $request)
    {
        $this->authorize('manage users');

        // التحقق من المدخلات
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:roles,name', // اسم الدور إجباري وفريد
            'permissions' => 'required|array|min:1', // يجب اختيار صلاحية واحدة على الأقل
            'permissions.*' => 'string|exists:permissions,name', // تأكد أن كل صلاحية مرسلة موجودة
        ], [
            'name.required' => 'الاسم مطلوب.',
            'name.unique' => 'اسم الدور موجود بالفعل.',
            'permissions.required' => 'يجب اختيار صلاحية واحدة على الأقل.',
            'permissions.*.exists' => 'حدث خطاء في الصلاحيات.',
        ]);

        // استخدام Transaction لضمان حفظ الدور والصلاحيات معاً
        DB::beginTransaction();
        try {
            $role = Role::create(['name' => $validated['name']]);
            $role->syncPermissions($validated['permissions']); // تعيين الصلاحيات المختارة للدور

            DB::commit();
            return redirect()->route('roles.index')->with('success', 'تم إنشاء الدور بنجاح.');

        } catch (\Exception $e) {
            DB::rollBack();
            logger()->error('Role Creation Error: ' . $e->getMessage());
            return redirect()->back()->withInput()->withErrors(['general' => 'حدث خطأ أثناء إنشاء الدور.']);
        }
    }

    /**
     * Display the specified resource. (Redirect to edit)
     */
    public function show(Role $role)
    {
        $this->authorize('manage users');

        return redirect()->route('roles.edit', $role);
    }

    /**
     * عرض فورم تعديل دور موجود.
     */
    public function edit(Role $role)
    {
        $this->authorize('manage users');

        // جلب كل الصلاحيات مجمعة ومترجمة
        $permissions = $this->getGroupedPermissionsWithTranslation();

        // جلب الصلاحيات المعينة حالياً لهذا الدور
        $rolePermissions = $role->permissions->pluck('name')->all();

        return Inertia::render('Roles/Edit', [
            'role' => $role,
            'permissions' => $permissions,
            'rolePermissions' => $rolePermissions, // تمرير الصلاحيات الحالية
        ]);
    }

    /**
     * تحديث دور موجود في قاعدة البيانات.
     */
    public function update(Request $request, Role $role)
    {
        $this->authorize('manage users');

        // التحقق من المدخلات (مع تجاهل الاسم الحالي للدور عند التحقق من التفرد)
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('roles', 'name')->ignore($role->id)],
            'permissions' => 'required|array|min:1',
            'permissions.*' => 'string|exists:permissions,name',
        ], [
            'name.required' => 'الاسم مطلوب.',
            'name.unique' => 'اسم الدور موجود بالفعل.',
            'permissions.required' => 'يجب اختيار صلاحية واحدة على الأقل.',
            'permissions.*.exists' => 'حدث خطاء في الصلاحيات.',
        ]);

        // تجنب تعديل أدوار أساسية جداً مثل Admin إذا أردت
        if (in_array($role->name, ['Admin'])) { // يمكنك إضافة أدوار أخرى هنا
            if ($role->name !== $validated['name']) {
                return redirect()->back()->withInput()->withErrors(['name' => 'لا يمكن تعديل اسم الدور الأساسي: ' . $role->name]);
            }
            // قد ترغب أيضاً في منع إزالة بعض الصلاحيات الأساسية من المدير
        }


        DB::beginTransaction();
        try {
            $role->update(['name' => $validated['name']]);
            $role->syncPermissions($validated['permissions']); // تحديث الصلاحيات (سيقوم بحذف القديم وإضافة الجديد)

            DB::commit();
            // تنظيف الكاش الخاص بالصلاحيات بعد التعديل
            app()[PermissionRegistrar::class]->forgetCachedPermissions();

            return redirect()->route('roles.index')->with('success', 'تم تعديل الدور بنجاح.');

        } catch (\Exception $e) {
            DB::rollBack();
            logger()->error('Role Update Error: ' . $e->getMessage());
            return redirect()->back()->withInput()->withErrors(['general' => 'حدث خطأ أثناء تعديل الدور.']);
        }
    }

    /**
     * Remove the specified resource from storage.
     * (معطل حالياً - لا نسمح بحذف الأدوار من الواجهة مبدئياً)
     */
    public function destroy(Role $role)
    {
        $this->authorize('manage users');
        // التحقق قبل الحذف (مثلاً، لا تحذف دور Admin أو دور معين له مستخدمون)
        if ($role->name === 'Admin') {
            return redirect()->back()->withErrors(['general' => 'لا يمكن حذف دور المدير الأساسي.']);
        }
        if ($role->users()->count() > 0) {
            return redirect()->back()->withErrors(['general' => 'لا يمكن حذف هذا الدور لوجود مستخدمين معينين له.']);
        }

         $role->delete(); // إذا سمحت بالحذف
         return redirect()->route('roles.index')->with('success', 'تم حذف الدور بنجاح.');

//        return redirect()->route('roles.index')->withErrors(['general' => 'حذف الأدوار غير مسموح به حالياً.']);
    }


    /**
     * دالة مساعدة لجلب وتجميع وترجمة الصلاحيات.
     *
     * @return array
     */
    private function getGroupedPermissionsWithTranslation(): array
    {
        $permissionsData = Permission::all()->map(function ($permission) {
            // محاولة استخلاص اسم الوحدة من اسم الصلاحية (مثال: 'view medicines' -> 'medicines')
            $parts = explode(' ', $permission->name);
            $groupKey = count($parts) > 1 ? $parts[1] : 'general'; // مفتاح المجموعة
            // ترجمة اسم المجموعة (اختياري)
            $groupTranslation = [
                'users' => 'المستخدمين والأدوار', 'dashboard' => 'لوحة التحكم', 'settings' => 'الإعدادات',
                'medicines' => 'الأدوية', 'suppliers' => 'الموردين', 'customers' => 'العملاء',
                'warehouses' => 'المخازن', 'stock' => 'المشتريات', 'sales' => 'المبيعات',
                'reports' => 'التقارير', 'inventory' => 'تقارير المخزون',
                // أضف ترجمات أخرى إذا لزم الأمر
            ];
            // تعديل لدمج stock entries و sales invoices و sales returns تحت مسمى واحد
            if (in_array($groupKey, ['entry', 'entries'])) $groupKey = 'stock';
            if (in_array($groupKey, ['invoice', 'invoices', 'return', 'returns'])) $groupKey = 'sales';
            if (in_array($groupKey, ['inventory'])) $groupKey = 'reports'; // دمج تقارير المخزون تحت التقارير


            $translatedGroupName = $groupTranslation[$groupKey] ?? ucfirst($groupKey); // استخدم الترجمة أو الاسم الإنجليزي مع حرف كبير

            return [
                'name' => $permission->name,
                'label_ar' => __('permissions.' . $permission->name), // جلب الترجمة من lang/ar/permissions.php
                'group' => $translatedGroupName, // اسم المجموعة بالعربية
            ];
        });

        // تجميع الصلاحيات حسب المفتاح group
        return $permissionsData->groupBy('group')->sortKeys()->all();
    }
}