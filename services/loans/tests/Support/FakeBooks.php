<?php

namespace Tests\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * books servisining xotiradagi nusxasi: reserve/release/exists chaqiruvlariga haqiqiy servisdek javob beradi.
 * Haqiqiy servis bilan birgalikdagi tekshiruv kompozit testda (docs/microservices.md).
 */
class FakeBooks
{
    /** @var array<int, int> kitob ID => bo'sh nusxalar */
    public array $stock = [];

    /** true bo'lsa, servis javob bermaydi (ulanish xatosi). */
    public bool $down = false;

    /** @var list<string> */
    public array $calls = [];

    private int $next = 1;

    public static function install(): self
    {
        $fake = new self;
        Http::fake(fn (Request $request) => $fake->handle($request));

        return $fake;
    }

    public function add(int $available = 1): int
    {
        $id = $this->next++;
        $this->stock[$id] = $available;

        return $id;
    }

    public function available(int $id): int
    {
        return $this->stock[$id];
    }

    public function handle(Request $request)
    {
        if ($this->down) {
            throw new ConnectionException('books servisi o\'chiq');
        }

        if (! preg_match('#/internal/books/(\d+)(?:/(reserve|release))?$#', $request->url(), $m)) {
            return Http::response([], 404);
        }

        $id = (int) $m[1];
        $action = $m[2] ?? null;
        $this->calls[] = ($action ?? 'show').":$id";

        if (! isset($this->stock[$id])) {
            return Http::response(['error' => ['code' => 'NOT_FOUND', 'message' => 'Resurs topilmadi', 'details' => new \stdClass]], 404);
        }

        if ($action === null) {
            return Http::response(['data' => ['id' => $id]], 200);
        }

        if ($action === 'reserve') {
            if ($this->stock[$id] < 1) {
                return Http::response(['error' => [
                    'code' => 'NO_COPIES_AVAILABLE',
                    'message' => "Bu kitobning bo'sh nusxasi qolmagan",
                    'details' => ['book_id' => $id, 'available_copies' => 0],
                ]], 409);
            }
            $this->stock[$id]--;

            return Http::response(null, 204);
        }

        $this->stock[$id]++;

        return Http::response(null, 204);
    }
}
