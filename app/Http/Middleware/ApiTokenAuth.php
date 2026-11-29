<?php

namespace App\Http\Middleware;

use App\Support\ApiError;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authorization: Bearer <API_TOKEN> sarlavhasini env'dagi token bilan solishtiradi (D-11).
 */
class ApiTokenAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('library.api_token');
        $given = (string) $request->bearerToken();

        if ($expected === '' || $given === '' || ! hash_equals($expected, $given)) {
            return ApiError::json('UNAUTHORIZED', "Token yo'q yoki noto'g'ri", 401, [], [
                'WWW-Authenticate' => 'Bearer',
            ]);
        }

        return $next($request);
    }
}
