<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * loans servisiga ichki so'rovlar (gateway'ning ichki porti, D-44).
 * Berilmalar jadvali loans servisiga tegishli: members servisi unga to'g'ridan-to'g'ri tegmaydi.
 */
class LoansClient
{
    /**
     * A'zo bo'yicha berilmalar soni (qulfsiz, faqat ko'rsatish uchun).
     *
     * @return array{active: int, total: int}
     */
    public function summary(int $memberId): array
    {
        return $this->parse($this->get("loans/by-member/$memberId"));
    }

    /**
     * O'chirishdan oldingi hisob. loans servisi shu a'zo uchun berish bilan bir xil qulfni oladi:
     * yo'lda turgan berish tugaguncha kutadi va uning natijasini ham hisobga oladi (D-44).
     *
     * @return array{active: int, total: int}
     */
    public function summaryForDeletion(int $memberId): array
    {
        return $this->parse($this->get("loans/by-member/$memberId/for-deletion"));
    }

    /**
     * @return array{active: int, total: int}
     */
    private function parse(Response $response): array
    {
        return [
            'active' => (int) $response->json('data.active'),
            'total' => (int) $response->json('data.total'),
        ];
    }

    private function get(string $path): Response
    {
        $http = Http::withToken((string) config('library.api_token'))
            ->acceptJson()
            ->connectTimeout(2)
            ->timeout(5);

        try {
            $response = $this->call($http, $path);
        } catch (ConnectionException) {
            throw $this->unavailable();
        }

        if (! $response->ok()) {
            throw $this->unavailable();
        }

        return $response;
    }

    private function call(PendingRequest $http, string $path): Response
    {
        return $http->get(rtrim((string) config('services.loans.url'), '/')."/api/v1/internal/$path");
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
