<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * loans servisiga ichki so'rovlar (ichki tarmoq, gateway'ning 8081 porti).
 * Berilmalar jadvali loans servisiga tegishli: books servisi unga to'g'ridan-to'g'ri tegmaydi (D-41).
 */
class LoansClient
{
    /**
     * Kitob bo'yicha berilmalar soni: aktiv va jami (tarix bilan).
     *
     * @return array{active: int, total: int}
     */
    public function summaryForBook(int $bookId): array
    {
        try {
            $response = Http::withToken((string) config('library.api_token'))
                ->acceptJson()
                ->connectTimeout(2)
                ->timeout(3)
                ->get(rtrim((string) config('services.loans.url'), '/')."/api/v1/internal/loans/by-book/$bookId");
        } catch (ConnectionException) {
            throw $this->unavailable();
        }

        if (! $response->ok()) {
            throw $this->unavailable();
        }

        return [
            'active' => (int) $response->json('data.active'),
            'total' => (int) $response->json('data.total'),
        ];
    }

    private function unavailable(): BusinessRuleException
    {
        return new BusinessRuleException(
            'DEPENDENCY_UNAVAILABLE',
            'loans servisi vaqtincha javob bermayapti',
            ['service' => 'loans'],
            503,
        );
    }
}
