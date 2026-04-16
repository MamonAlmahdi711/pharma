<?php namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Medicine;
use App\Models\MedicineStockItem;
use App\Models\User;
use App\Notifications\LowStockSummaryNotification;
use App\Notifications\NearExpirySummaryNotification;
use App\Notifications\ExpiredStockSummaryNotification;
use Illuminate\Support\Facades\Notification; // <-- لاستخدام Notification facade
use Carbon\Carbon;

class CheckStockLevels extends Command {
    protected $signature = 'check:stock-levels';
    protected $description = 'Check inventory levels for low stock, near expiry, and expired items and notify relevant users.';

    public function handle(): int {
        $this->info('Starting stock level checks...');

        // --- 1. البحث عن المستخدمين المستهدفين بالإشعارات ---
        // (Admin, Pharmacist, Stock Keeper)
        $targetUsers = User::whereHas('roles', function ($query) {
            $query->whereIn('name', ['Admin', 'Pharmacist', 'Stock Keeper']);
        })->get();

        if ($targetUsers->isEmpty()) {
            $this->warn('No target users found for notifications. Exiting.');
            return Command::SUCCESS;
        }
        $this->info("Found {$targetUsers->count()} users to notify.");

        // --- 2. فحص المخزون المنخفض ---
        $lowStockMedicinesCount = Medicine::where('is_active', true)
            ->whereNotNull('low_stock_threshold')->where('low_stock_threshold', '>', 0)
            ->withSum(['stockItems' => fn ($q) => $q->where('quantity', '>', 0)], 'quantity')
            ->get()->filter(fn ($m) => ($m->stock_items_sum_quantity ?? 0) <= $m->low_stock_threshold)->count();

        if ($lowStockMedicinesCount > 0) {
            $this->line("Found {$lowStockMedicinesCount} low stock medicines.");
            // إرسال الإشعار للمستخدمين
            Notification::send($targetUsers, new LowStockSummaryNotification($lowStockMedicinesCount));
        } else {
            $this->line('No low stock medicines found.');
        }


        // --- 3. فحص قريب الانتهاء (مثلاً خلال 3 أشهر) ---
        $nearExpiryMonths = 3;
        $today = Carbon::now()->startOfDay();
        $targetExpiryDate = Carbon::now()->addMonths($nearExpiryMonths)->endOfDay();
        $nearExpiryCount = MedicineStockItem::where('quantity', '>', 0)
            ->whereNotNull('expiry_date')
            ->whereBetween('expiry_date', [$today->copy()->addDay(), $targetExpiryDate]) // من الغد حتى نهاية الفترة
            ->count();

        if ($nearExpiryCount > 0) {
            $this->line("Found {$nearExpiryCount} near expiry items (within {$nearExpiryMonths} months).");
            Notification::send($targetUsers, new NearExpirySummaryNotification($nearExpiryCount, $nearExpiryMonths));
        } else {
            $this->line('No near expiry items found.');
        }


        // --- 4. فحص منتهي الصلاحية ---
        $expiredCount = MedicineStockItem::where('quantity', '>', 0)
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '<=', $today->copy()->endOfDay())
            ->count();

        if ($expiredCount > 0) {
            $this->line("Found {$expiredCount} expired items.");
            Notification::send($targetUsers, new ExpiredStockSummaryNotification($expiredCount));
        } else {
            $this->line('No expired items found.');
        }


        $this->info('Stock level checks completed.');
        return Command::SUCCESS;
    }
}