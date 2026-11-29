<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Fine;
use Illuminate\Support\Facades\DB;

class FineService
{
    /**
     * Jarimani to'langan deb belgilash. Allaqachon to'langan bo'lsa 409 ALREADY_PAID.
     */
    public function pay(int $fineId): Fine
    {
        return DB::transaction(function () use ($fineId) {
            $fine = Fine::query()->whereKey($fineId)->lockForUpdate()->firstOrFail();

            if ($fine->isPaid()) {
                throw new BusinessRuleException(
                    'ALREADY_PAID',
                    "Bu jarima allaqachon to'langan",
                    ['fine_id' => $fine->id, 'paid_at' => $fine->paid_at->utc()->format('Y-m-d\TH:i:s\Z')],
                );
            }

            $fine->paid_at = now();
            $fine->save();

            return $fine->refresh();
        });
    }
}
