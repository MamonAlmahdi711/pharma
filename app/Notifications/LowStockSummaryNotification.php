<?php namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LowStockSummaryNotification extends Notification {
    use Queueable;

    public $lowStockCount; // عدد الأصناف منخفضة المخزون

    public function __construct(int $lowStockCount) {
        $this->lowStockCount = $lowStockCount;
    }

    // تحديد القنوات (فقط قاعدة البيانات حالياً)
    public function via(object $notifiable): array {
        return ['database']; // يمكن إضافة 'mail' لاحقاً
    }

    // تحديد البيانات التي ستخزن في قاعدة البيانات
    public function toDatabase(object $notifiable): array {
        if ($this->lowStockCount <= 0) return []; // لا ترسل إشعار إذا كان العدد صفر

        return [
            'message' => "يوجد {$this->lowStockCount} صنف تحت حد الطلب.",
            'link' => route('reports.inventory.low-stock'), // رابط لتقرير المخزون المنخفض
            'icon' => '📉', // أيقونة مقترحة
        ];
    }

    // يمكنك إضافة toMail() هنا لإرسال بريد إلكتروني أيضاً
    // public function toMail(object $notifiable): MailMessage { ... }
}