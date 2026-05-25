<?php

namespace Aghajani\Trading\Infrastructure\Persistence;

use Aghajani\Trading\Domain\Repositories\WalletRepositoryInterface;

class WPWalletRepository implements WalletRepositoryInterface
{
    private \wpdb $wpdb;

    public function __construct()
    {
        global $wpdb;
        $this->wpdb = $wpdb;
    }

    public function getWalletForUpdate(int $userId, string $assetType): ?array
    {
        $tableName = $this->wpdb->prefix . 'agh_wallets';
        
        // نکته بسیار مهم: FOR UPDATE سطر را قفل می‌کند تا درخواست‌های همزمان نتوانند موجودی را همزمان بخوانند
        $sql = $this->wpdb->prepare(
            "SELECT * FROM {$tableName} WHERE user_id = %d AND asset_type = %s FOR UPDATE",
            $userId,
            $assetType
        );

        $result = $this->wpdb->get_row($sql, ARRAY_A);
        return $result ?: null;
    }

    public function updateBalance(int $walletId, float $newBalance): bool
    {
        $tableName = $this->wpdb->prefix . 'agh_wallets';
        
        $updated = $this->wpdb->update(
            $tableName,
            ['balance' => $newBalance],
            ['id' => $walletId],
            ['%f'],
            ['%d']
        );

        return $updated !== false;
    }

    public function recordLedgerTransaction(int $walletId, string $type, float $amount, ?string $referenceId = null, ?string $description = null): bool
    {
        $tableName = $this->wpdb->prefix . 'agh_ledger_transactions';
        
        $inserted = $this->wpdb->insert(
            $tableName,
            [
                'wallet_id' => $walletId,
                'transaction_type' => $type,
                'amount' => $amount,
                'reference_id' => $referenceId,
                'description' => $description
            ],
            ['%d', '%s', '%f', '%s', '%s']
        );

        return $inserted > 0;
    }
    
    // متد کمکی برای ایجاد کیف پول در صورت عدم وجود
    public function createWalletIfNotExists(int $userId, string $assetType): int
    {
        $tableName = $this->wpdb->prefix . 'agh_wallets';
        
        $exists = $this->wpdb->get_var($this->wpdb->prepare(
            "SELECT id FROM {$tableName} WHERE user_id = %d AND asset_type = %s",
            $userId, $assetType
        ));

        if ($exists) {
            return (int) $exists;
        }

        $this->wpdb->insert(
            $tableName,
            ['user_id' => $userId, 'asset_type' => $assetType, 'balance' => 0],
            ['%d', '%s', '%f']
        );

        return $this->wpdb->insert_id;
    }
}