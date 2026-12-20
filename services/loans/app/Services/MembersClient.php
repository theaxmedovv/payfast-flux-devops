<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * members servisiga ichki so'rovlar (gateway'ning ichki porti, D-44).
 * A'zolar jadvali members servisiga tegishli: loans servisi a'zoni faqat o'qiydi (holatini o'zgartirmaydi).
 */
class MembersClient
{
    /**
     * A'zo va uning holati (active, blocked, deleting). Topilmasa null. members javob bermasa, 503.
     *
     * @return array{id: int, status: string}|null
     */
    public function find(int $memberId): ?array
    {
        $http = Http::withToken((string) config('library.api_token'))
            ->acceptJson()
            ->connectTimeout(2)
            ->timeout(3);

        try {
            $response = $http->get(rtrim((string) config('services.members.url'), '/')."/api/v1/internal/members/$memberId");
        } catch (ConnectionException) {
            throw $this->unavailable();
        }

        if ($response->status() === 404) {
            return null;
        }

        if (! $response->successful()) {
            throw $this->unavailable();
        }

        return ['id' => (int) $response->json('data.id'), 'status' => (string) $response->json('data.status')];
    }

    private function unavailable(): BusinessRuleException
    {
        return new BusinessRuleException(
            'DEPENDENCY_UNAVAILABLE',
            'members servisi vaqtincha javob bermayapti',
            ['service' => 'members'],
            503,
        );
    }
}
