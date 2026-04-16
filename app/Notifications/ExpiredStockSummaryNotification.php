<?php namespace App\Notifications;
// ... (use statements) ...
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ExpiredStockSummaryNotification extends Notification {
    use Queueable;
    public $expiredCount;

    public function __construct(int $expiredCount) {
        $this->expiredCount = $expiredCount;
    }
    public function via(object $notifiable): array { return ['database']; }

    public function toDatabase(object $notifiable): array {
        if ($this->expiredCount <= 0) return [];
        return [
            'message' => "يوجد {$this->expiredCount} دفعة منتهية الصلاحية في المخزون.",
            'link' => route('reports.inventory.expired'), // رابط للتقرير
            'icon' => '❌',
        ];
    }
}