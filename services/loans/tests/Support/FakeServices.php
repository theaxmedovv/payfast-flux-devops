<?php

namespace Tests\Support;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * loans servisi chaqiradigan ikkala servis (books va members) uchun bitta Http::fake.
 */
final class FakeServices
{
    public function __construct(
        public readonly FakeBooks $books,
        public readonly FakeMembers $members,
    ) {}

    public static function install(): self
    {
        $fake = new self(new FakeBooks, new FakeMembers);

        Http::fake(fn (Request $request) => str_contains($request->url(), '/internal/members')
            ? $fake->members->handle($request)
            : $fake->books->handle($request));

        return $fake;
    }
}
