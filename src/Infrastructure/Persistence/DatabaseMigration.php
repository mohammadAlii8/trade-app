<?php

namespace Aghajani\Trading\Infrastructure\Persistence;

class DatabaseMigration
{
    private $wpdb;
    private string $charset_collate;

    public function __construct()
    {
        global $wpdb;
        $this->wpdb = $wpdb;
        $this->charset_collate = $wpdb->get_charset_collate();
    }

    public function up(): void
    {
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');

        $this->createWalletsTable();
        $this->createLedgerTable();
        $this->createTradesTable();
    }

    private function createWalletsTable(): void
    {
        $table_name = $this->wpdb->prefix . 'agh_wallets';
        
        $sql = "CREATE TABLE $table_name (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id bigint(20) UNSIGNED NOT NULL,
            asset_type varchar(20) NOT NULL DEFAULT 'fiat', /* 'fiat' or 'silver' */
            balance decimal(24,4) NOT NULL DEFAULT 0.0000,
            locked_balance decimal(24,4) NOT NULL DEFAULT 0.0000, /* برای سفارشات باز (Pending) */
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY user_asset (user_id, asset_type)
        ) {$this->charset_collate} ENGINE=InnoDB;";

        dbDelta($sql);
    }

    private function createLedgerTable(): void
    {
        // این جدول Append-Only است (غیرقابل تغییر) و تاریخچه دقیق مالی را نگه می‌دارد
        $table_name = $this->wpdb->prefix . 'agh_ledger_transactions';

        $sql = "CREATE TABLE $table_name (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            wallet_id bigint(20) UNSIGNED NOT NULL,
            transaction_type varchar(50) NOT NULL, /* deposit, withdraw, buy, sell, fee */
            amount decimal(24,4) NOT NULL, /* مقادیر مثبت برای واریز، منفی برای برداشت */
            reference_id varchar(100) NULL, /* شماره پیگیری بانک یا سیستم */
            description text NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY wallet_id (wallet_id),
            KEY transaction_type (transaction_type)
        ) {$this->charset_collate} ENGINE=InnoDB;";

        dbDelta($sql);
    }

    private function createTradesTable(): void
    {
        $table_name = $this->wpdb->prefix . 'agh_trades';

        $sql = "CREATE TABLE $table_name (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id bigint(20) UNSIGNED NOT NULL,
            trade_type enum('buy', 'sell') NOT NULL,
            weight_grams decimal(10,4) NOT NULL,
            price_per_gram bigint(20) UNSIGNED NOT NULL, /* قیمت لحظه‌ای در زمان معامله (تومان) */
            total_price bigint(20) UNSIGNED NOT NULL,
            fee_amount bigint(20) UNSIGNED NOT NULL DEFAULT 0,
            status enum('pending', 'completed', 'failed', 'cancelled') NOT NULL DEFAULT 'pending',
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY user_id (user_id),
            KEY status (status)
        ) {$this->charset_collate} ENGINE=InnoDB;";

        dbDelta($sql);
    }
}