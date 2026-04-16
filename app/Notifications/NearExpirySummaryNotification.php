<?php namespace App\Notifications;
// ... (use statements) ...
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NearExpirySummaryNotification extends Notification {
    use Queueable;
    public $nearExpiryCount;
    public $months;

    public function __construct(int $nearExpiryCount, int $months) {
        $this->nearExpiryCount = $nearExpiryCount;
        $this->months = $months;
    }

    public function via(object $notifiable): array { return ['database']; }

    public function toDatabase(object $notifiable): array {
        if ($this->nearExpiryCount <= 0) return [];
        return [
            'message' => "يوجد {$this->nearExpiryCount} دفعة ستنتهي صلاحيتها خلال {$this->months} أشهر.",
            'link' => route('reports.inventory.near-expiry', ['months' => $this->months]), // رابط للتقرير مع تحديد الفترة
            'icon' => '⏳',
        ];
    }
}