<?php

namespace App\Support;

use App\Exceptions\BusinessRuleException;
use Illuminate\Database\DetectsLostConnections;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use PDOException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Yagona xato formati (D-09):
 * {"error": {"code": "...", "message": "...", "details": {...}}}
 */
final class ApiError
{
    use DetectsLostConnections;

    private const CONNECTION_MARKERS = [
        'could not translate host name',
        'connection refused',
        'could not connect to server',
        'connection timed out',
        'timeout expired',
        'no route to host',
    ];

    /**
     * @param  array<string, mixed>  $details
     * @param  array<string, string>  $headers
     */
    public static function json(string $code, string $message, int $status, array $details = [], array $headers = []): JsonResponse
    {
        return response()->json([
            'error' => [
                'code' => $code,
                'message' => $message,
                'details' => $details === [] ? new \stdClass : $details,
            ],
        ], $status, $headers);
    }

    /**
     * Istalgan istisnoni yagona formatga o'tkazadi. Stack trace hech qachon qaytarilmaydi (NFR-8).
     */
    public static function fromThrowable(Throwable $e): JsonResponse
    {
        if ($e instanceof BusinessRuleException) {
            return self::json($e->errorCode, $e->getMessage(), $e->status, $e->details);
        }

        if ($e instanceof ValidationException) {
            return self::json('VALIDATION_ERROR', "Ma'lumotlar noto'g'ri", 422, $e->errors());
        }

        if (self::isConnectionFailure($e)) {
            return self::json('DB_UNAVAILABLE', 'Baza vaqtincha ishlamayapti', 503);
        }

        if ($e instanceof QueryException) {
            // So'nggi himoya chizig'i: tekshiruvdan keyin ham baza cheklovi buzilsa (parallel so'rovlar).
            $sqlState = (string) $e->getCode();

            if ($sqlState === '23505' && str_contains($e->getMessage(), 'books_isbn_unique')) {
                return self::json('VALIDATION_ERROR', "Ma'lumotlar noto'g'ri", 422, ['isbn' => ['ISBN allaqachon mavjud']]);
            }

            if ($sqlState === '23505' && str_contains($e->getMessage(), 'members_email_unique')) {
                return self::json('VALIDATION_ERROR', "Ma'lumotlar noto'g'ri", 422, ['email' => ['Email allaqachon mavjud']]);
            }

            if (in_array($sqlState, ['23503', '23505', '23514'], true)) {
                return self::json('CONFLICT', "Amal ma'lumotlar bazasi cheklovi tufayli bajarilmadi", 409);
            }
        }

        if ($e instanceof HttpExceptionInterface) {
            $status = $e->getStatusCode();
            [$code, $message] = match ($status) {
                400 => ['BAD_REQUEST', "So'rov noto'g'ri"],
                401 => ['UNAUTHORIZED', "Token yo'q yoki noto'g'ri"],
                403 => ['FORBIDDEN', "Ruxsat yo'q"],
                404 => ['NOT_FOUND', 'Resurs topilmadi'],
                405 => ['METHOD_NOT_ALLOWED', 'Bu metod ushbu manzil uchun ruxsat etilmagan'],
                413 => ['PAYLOAD_TOO_LARGE', "So'rov hajmi juda katta"],
                429 => ['TOO_MANY_REQUESTS', "So'rovlar soni chegaradan oshdi, keyinroq urinib ko'ring"],
                default => ['HTTP_ERROR', "So'rovni bajarib bo'lmadi"],
            };

            $headers = array_intersect_key(
                $e->getHeaders(),
                array_flip(['Retry-After', 'X-RateLimit-Limit', 'X-RateLimit-Remaining', 'Allow']),
            );

            return self::json($code, $message, $status, [], $headers);
        }

        return self::json('INTERNAL_ERROR', 'Ichki xatolik', 500);
    }

    public static function isConnectionFailure(Throwable $e): bool
    {
        $probe = new self;

        for ($current = $e; $current !== null; $current = $current->getPrevious()) {
            if ($probe->causedByLostConnection($current)) {
                return true;
            }

            $sqlState = $current instanceof PDOException
                ? (string) ($current->errorInfo[0] ?? $current->getCode())
                : '';

            if ($sqlState !== '' && str_starts_with($sqlState, '08')) {
                return true;
            }

            $message = strtolower($current->getMessage());

            foreach (self::CONNECTION_MARKERS as $marker) {
                if (str_contains($message, $marker)) {
                    return true;
                }
            }
        }

        return false;
    }
}
