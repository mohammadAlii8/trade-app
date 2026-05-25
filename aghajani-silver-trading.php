<?php
/**
 * Plugin Name: Aghajani Silver Trading Platform
 * Description: سیستم حرفه‌ای خرید و فروش ساچمه و شمش نقره (Enterprise Grade)
 * Version: 1.0.0
 * Author: Aghajani Dev Team
 * Text Domain: agh-silver
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit; // جلوگیری از دسترسی مستقیم
}

// لود کردن فایل‌های Composer
require_once __DIR__ . '/vendor/autoload.php';

use Aghajani\Trading\Infrastructure\Persistence\DatabaseMigration;

/**
 * هوک فعال‌سازی افزونه
 * در زمان فعال‌سازی، جداول دیتابیس ساخته می‌شوند
 */
register_activation_hook(__FILE__, function () {
    $migration = new DatabaseMigration();
    $migration->up();
});

// در قدم‌های بعدی، کلاس Container یا Bootstrap اصلی سیستم را اینجا Initialize می‌کنیم.
use Aghajani\Trading\Infrastructure\Persistence\WPWalletRepository;
use Aghajani\Trading\Application\Services\WalletService;

// این هوک فقط برای تست است و بعداً حذف می‌شود
add_action('init', function() {
    // فقط ادمین کل بتواند تست را اجرا کند و حتما پارامتر تست در URL باشد
    if (isset($_GET['test_wallet']) && current_user_can('manage_options')) {
        
        $userId = get_current_user_id();
        $repository = new WPWalletRepository();
        $walletService = new WalletService($repository);

        try {
            // شبیه‌سازی واریز ۵۰ میلیون تومان به کیف پول کاربر فعلی
            $walletService->deposit(
                $userId, 
                'fiat', 
                50000000, 
                'TEST-REF-' . time(), 
                'شارژ تستی حساب برای توسعه'
            );
            
            wp_die('تست موفقیت‌آمیز بود! دیتابیس را چک کنید. ۵۰ میلیون تومان به کیف پول فیات شما اضافه شد و در جدول Ledger ثبت گردید.');
            
        } catch (\Exception $e) {
            wp_die('خطا در تست: ' . $e->getMessage());
        }
    }
});