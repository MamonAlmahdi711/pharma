<?php namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification; // <-- لاستخدامه في تمييز كمقروء

class NotificationController extends Controller {

    // جلب إشعارات المستخدم الحالي (غير المقروءة + آخر 5 مقروءة مثلاً)
    public function index(Request $request) {
        $user = $request->user();
        $unreadLimit = 10; // حد الإشعارات غير المقروءة للعرض
        $readLimit = 5;   // حد الإشعارات المقروءة للعرض

        $unreadNotifications = $user->unreadNotifications()->limit($unreadLimit)->get();
        // نحسب كم نحتاج من المقروءة لإكمال 5 إشعارات إجمالاً (مثلاً)
        $readNeeded = max(0, $readLimit - $unreadNotifications->count());
        $readNotifications = $readNeeded > 0 ? $user->readNotifications()->limit($readNeeded)->get() : collect();

        // دمج النتائج (يمكن تحسين هذا)
        $notifications = $unreadNotifications->merge($readNotifications);

        return response()->json([
            'notifications' => $notifications,
            'unread_count' => $user->unreadNotifications()->count(), // العدد الإجمالي غير المقروء
        ]);
    }

    // تمييز إشعار معين كمقروء
    public function markAsRead(Request $request, DatabaseNotification $notification) {
        // التأكد من أن الإشعار يخص المستخدم الحالي
        if ($notification->notifiable_id !== $request->user()->id) {
            abort(403);
        }
        $notification->markAsRead();
        return response()->noContent(); // لا يوجد محتوى للإرجاع
    }

    // تمييز كل الإشعارات كمقروءة
    public function markAllAsRead(Request $request) {
        $request->user()->unreadNotifications->markAsRead(); // تمييز الكل كمقروء
        return response()->noContent();
    }
}