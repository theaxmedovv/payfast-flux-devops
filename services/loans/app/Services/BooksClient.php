<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * books servisiga ichki so'rovlar (gateway'ning ichki porti, D-41).
 * Nusxalar soni books servisiga tegishli: loans servisi uni faqat reserve/release orqali o'zgartiradi.
 */
class BooksClient
{
    /** Kitob mavjudmi (validatsiya uchun). books javob bermasa, 503. */
    public function exists(int $bookId): bool
    {
        $response = $this->send(fn (PendingRequest $http) => $http->get($this->url("books/$bookId")));

        if ($response->status() === 404) {
            return false;
        }

        $this->ensureOk($response);

        return true;
    }

    /**
     * Bitta nusxani band qiladi (BR-1).
     *
     * @return bool false: kitob topilmadi
     */
    public function reserve(int $bookId): bool
    {
        $response = $this->send(fn (PendingRequest $http) => $http->post($this->url("books/$bookId/reserve")));

        if ($response->status() === 404) {
            return false;
        }

        if ($response->status() === 409) {
            throw new BusinessRuleException(
                (string) $response->json('error.code', 'NO_COPIES_AVAILABLE'),
                (string) $response->json('error.message', "Bu kitobning bo'sh nusxasi qolmagan"),
                (array) $response->json('error.details', ['book_id' => $bookId]),
            );
        }

        $this->ensureOk($response);

        return true;
    }

    /** Bitta nusxani qaytaradi. Muvaffaqiyatsiz bo'lsa, 503 (chaqiruvchi tranzaksiyani bekor qiladi). */
    public function release(int $bookId): void
    {
        $this->ensureOk($this->send(fn (PendingRequest $http) => $http->post($this->url("books/$bookId/release"))));
    }

    /**
     * @param  callable(PendingRequest): Response  $call
     */
    private function send(callable $call): Response
    {
        $http = Http::withToken((string) config('library.api_token'))
            ->acceptJson()
            ->connectTimeout(2)
            ->timeout(3);

        try {
            return $call($http);
        } catch (ConnectionException) {
            throw $this->unavailable();
        }
    }

    private function ensureOk(Response $response): void
    {
        if (! $response->successful()) {
            throw $this->unavailable();
        }
    }

    private function url(string $path): string
    {
        return rtrim((string) config('services.books.url'), '/')."/api/v1/internal/$path";
    }

    private function unavailable(): BusinessRuleException
    {
        return new BusinessRuleException(
            'DEPENDENCY_UNAVAILABLE',
            'books servisi vaqtincha javob bermayapti',
            ['service' => 'books'],
            503,
        );
    }
}
