<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): string|null
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return array_merge(parent::share($request), [
            // --- مشاركة بيانات المستخدم المسجل دخوله ---
            'auth' => function () use ($request) {
                return [
                    'user' => $request->user() ? [
                        'id' => $request->user()->id,
                        'name' => $request->user()->name,
                        'email' => $request->user()->email,
                        // --- إضافة الأدوار والصلاحيات هنا ---
                        'roles' => $request->user()->getRoleNames(), // مصفوفة بأسماء الأدوار
                        'permissions' => $request->user()->getAllPermissions()->pluck('name'), // مصفوفة بأسماء كل الصلاحيات (المباشرة وعبر الأدوار)
                        // --- إضافة عدد الإشعارات غير المقروءة ---
                        'unreadNotificationsCount' => $request->user()->unreadNotifications()->count(),
                        // ------------------------------------
                    ] : null,
                ];
            },
            // --- رسائل الحالة Flash Messages ---
            'flash' => function () use ($request) {
                return [
                    'success' => $request->session()->get('success'),
                    'error' => $request->session()->get('error'), // يمكنك استخدام error أيضاً
                ];
            },
            // يمكنك إضافة بيانات مشتركة أخرى هنا
        ]);
    }
}
