<?php

namespace Tests\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * members servisining xotiradagi nusxasi: GET /api/v1/internal/members/{id} ga haqiqiy servisdek javob beradi.
 * Haqiqiy servis bilan birgalikdagi tekshiruv kompozit testda (docs/microservices.md).
 */
class FakeMembers
{
    /** @var array<int, string> a'zo ID => holat (active, blocked, deleting) */
    public array $status = [];

    /** true bo'lsa, servis javob bermaydi (ulanish xatosi). */
    public bool $down = false;

    /** @var list<int> so'ralgan a'zo ID lari */
    public array $calls = [];

    private int $next = 1;

    public function add(string $status = 'active'): FakeMember
    {
        $id = $this->next++;
        $this->status[$id] = $status;

        return new FakeMember($id);
    }

    public function handle(Request $request)
    {
        if ($this->down) {
            throw new ConnectionException("members servisi o'chiq");
        }

        if (! preg_match('#/internal/members/(\d+)$#', $request->url(), $m)) {
            return Http::response([], 404);
        }

        $id = (int) $m[1];
        $this->calls[] = $id;

        if (! isset($this->status[$id])) {
            return Http::response(['error' => ['code' => 'NOT_FOUND', 'message' => 'Resurs topilmadi', 'details' => new \stdClass]], 404);
        }

        return Http::response(['data' => ['id' => $id, 'status' => $this->status[$id]]], 200);
    }
}
