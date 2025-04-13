<?php

namespace App\Http\Controllers;

use App\Models\User; // <-- نموذج المستخدم
use Illuminate\Http\Request;
use Inertia\Inertia;
use Spatie\Permission\Models\Role; // <-- نموذج الدور
use Illuminate\Support\Facades\Hash; // <-- لتجزئة كلمة المرور
use Illuminate\Support\Facades\Auth; // <-- للتحقق من المستخدم الحالي
use Illuminate\Validation\Rule;     // <-- لاستخدام Rule للتحقق من التفرد
use Illuminate\Validation\Rules\Password; // <-- لقواعد كلمة المرور
use Illuminate\Support\Facades\DB;      // <-- لاستخدام Transaction
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Spatie\Permission\PermissionRegistrar;

class UserController extends Controller
{
    /**
     * عرض قائمة بالمستخدمين.
     */
    public function index()
    {
        $this->authorize('manage users');
        // جلب المستخدمين مع أدوارهم
        // استبعاد المستخدم الحالي من القائمة (اختياري، لمنع تعديل/حذف النفس)
        $users = User::where('id', '!=', Auth::id())
            ->with('roles:id,name') // تحميل أسماء الأدوار فقط
            ->latest('id')
            ->paginate(15);

        return Inertia::render('Users/Index', [
            'users' => $users,
        ]);
    }

    /**
     * عرض فورم إنشاء مستخدم جديد.
     */
    public function create()
    {
        $this->authorize('manage users');
        // جلب كل الأدوار المتاحة لتعيينها للمستخدم الجديد
        $roles = Role::orderBy('name')->get(['id', 'name']);

        return Inertia::render('Users/Create', [
            'roles' => $roles,
        ]);
    }

    /**
     * تخزين مستخدم جديد في قاعدة البيانات.
     */
    public function store(Request $request)
    {
        $this->authorize('manage users');
        // التحقق من المدخلات
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'password' => ['required', 'confirmed', Password::defaults(), 'min:8'], // كلمة المرور وتأكيدها
            'roles' => 'nullable|array', // الأدوار اختيارية عند الإنشاء، يمكن تعيينها لاحقاً
            'roles.*' => 'string|exists:roles,name', // تأكد أن الأدوار المرسلة موجودة
        ], [
            'roles.*.exists' => 'الأدوار المحددة غير صحيحة.',
            'password.confirmed' => 'كلمة المرور غير متطابقة.',
            'email.unique' => 'البريد الألكتروني مستخدم بالفعل.',
            'password.required' => 'يجب اختيار كلمة المرور.',
            'roles.required' => 'يجب تحديد الادوار.',
            'email.required' => 'يجب اختيار بريد الكتروني.',
            'name.required' => 'يجب اختيار اسم المستخدم.',
            'email.email' => 'يرجى ادخال بريد الكتروني صالح.',
            'password.min' => 'كلمة المرور يجب ان تكون على الاقل :min احرف.',
        ]);

        DB::beginTransaction();
        try {
            // إنشاء المستخدم
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                // يمكنك إضافة created_by هنا إذا أردت تتبع من أنشأ المستخدم
                // 'created_by' => Auth::id(),
            ]);

            // تعيين الأدوار المختارة (إذا تم اختيار أي دور)
            if (!empty($validated['roles'])) {
                $user->syncRoles($validated['roles']);
            }

            DB::commit();
            return redirect()->route('users.index')->with('success', 'تم إنشاء المستخدم بنجاح.');

        } catch (\Exception $e) {
            DB::rollBack();
            logger()->error('User Creation Error: ' . $e->getMessage());
            return redirect()->back()->withInput()->withErrors(['general' => 'حدث خطأ أثناء إنشاء المستخدم.']);
        }
    }

    /**
     * Display the specified resource. (Redirect to edit)
     */
    public function show(User $user)
    {

        return redirect()->route('users.edit', $user);
    }

    /**
     * عرض فورم تعديل مستخدم موجود.
     */
    public function edit(User $user)
    {
        $this->authorize('manage users');
        // منع تعديل المستخدم لنفسه عبر هذه الواجهة (يستخدم صفحة البروفايل)
        if ($user->id === Auth::id()) {
            abort(403, 'لا يمكنك تعديل ملفك الشخصي من هنا.');
        }

        // جلب كل الأدوار المتاحة
        $roles = Role::orderBy('name')->get(['id', 'name']);
        // جلب أسماء الأدوار الحالية للمستخدم
        $userRoles = $user->getRoleNames()->toArray();

        return Inertia::render('Users/Edit', [
            'userToEdit' => $user, // تمرير المستخدم المراد تعديله
            'roles' => $roles,       // كل الأدوار المتاحة
            'userRoles' => $userRoles, // الأدوار الحالية للمستخدم
        ]);
    }

    /**
     * تحديث مستخدم موجود في قاعدة البيانات.
     */
    public function update(Request $request, User $user)
    {
        $this->authorize('manage users');
        // منع تعديل المستخدم لنفسه عبر هذه الواجهة
        if ($user->id === Auth::id()) {
            abort(403, 'لا يمكنك تعديل ملفك الشخصي من هنا.');
        }

        // التحقق من المدخلات
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)], // تجاهل الايميل الحالي
            'password' => ['nullable', 'confirmed', Password::defaults()], // كلمة المرور اختيارية عند التعديل
            'roles' => 'nullable|array',
            'roles.*' => 'string|exists:roles,name',
        ], [
            'name.required' => 'يرجى ادخال الاسم.',
            'email.required' => 'يرجى ادخال البريد الالكتروني.',
            'email.email' => 'يرجى ادخال بريد الكتروني صالح.',
            'password.confirmed' => 'كلمة المرور غير متطابقة.',
            'roles.*.exists' => 'الأدوار المحددة غير صحيحة.',
        ]);

        DB::beginTransaction();
        try {
            // تحديث البيانات الأساسية
            $userData = [
                'name' => $validated['name'],
                'email' => $validated['email'],
            ];
            // تحديث كلمة المرور فقط إذا تم إدخال كلمة مرور جديدة
            if (!empty($validated['password'])) {
                $userData['password'] = Hash::make($validated['password']);
            }
            $user->update($userData);

            // مزامنة الأدوار (تحديث الأدوار)
            $user->syncRoles($validated['roles'] ?? []); // مرر مصفوفة فارغة إذا لم يتم اختيار أدوار لإزالة كل الأدوار

            DB::commit();
            // تنظيف الكاش الخاص بالصلاحيات بعد تعديل أدوار المستخدم
            app()[PermissionRegistrar::class]->forgetCachedPermissions();

            return redirect()->route('users.index')->with('success', 'تم تعديل المستخدم بنجاح.');

        } catch (\Exception $e) {
            DB::rollBack();
            logger()->error('User Update Error: ' . $e->getMessage());
            return redirect()->back()->withInput()->withErrors(['general' => 'حدث خطأ أثناء تعديل المستخدم.']);
        }
    }

    /**
     * Remove the specified resource from storage.
     * (معطل حالياً - لا نسمح بحذف المستخدمين من الواجهة مبدئياً)
     */
    public function destroy(User $user)
    {
        $this->authorize('manage users');
        // منع حذف المستخدم لنفسه
        if ($user->id === Auth::id()) {
            return redirect()->back()->withErrors(['general' => 'لا يمكنك حذف حسابك بنفسك.']);
        }
        // منع حذف مستخدم Admin أساسي (مثلاً ID=1 أو له دور Admin)
        if ($user->id === 1 || $user->hasRole('Admin')) { // تأكد من اسم دور المدير عندك
            return redirect()->back()->withErrors(['general' => 'لا يمكن حذف حساب المدير الأساسي.']);
        }

         $user->delete(); // إذا سمحت بالحذف
         return redirect()->route('users.index')->with('success', 'تم حذف المستخدم بنجاح.');

//        return redirect()->route('users.index')->withErrors(['general' => 'حذف المستخدمين غير مسموح به حالياً.']);
    }
}