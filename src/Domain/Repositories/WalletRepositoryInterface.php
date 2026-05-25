<?php

namespace Aghajani\Trading\Domain\Repositories;

interface WalletRepositoryInterface
{
    /**
     * گرفتن موجودی کیف پول همراه با قفل کردن سطر در دیتابیس (Pessimistic Locking)
     */
    public function getWalletForUpdate(int $userId, string $assetType): ?array;

    /**
     * بروزرسانی موجودی کیف پول
     */
    public function updateBalance(int $walletId, float $newBalance): bool;

    /**
     * ثبت تراکنش در دفتر کل (Ledger) که غیرقابل تغییر است
     */
    public function recordLedgerTransaction(int $walletId, string $type, float $amount, ?string $referenceId = null, ?string $description = null): bool;
}