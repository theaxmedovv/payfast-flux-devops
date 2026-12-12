<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Loan;
use Illuminate\Http\JsonResponse;

/**
 * Faqat books servisi uchun ichki endpoint (D-41): kitob o'chirishdan oldin berilmalar soni.
 */
class InternalLoanController extends Controller
{
    public function summaryForBook(int $book): JsonResponse
    {
        return response()->json(['data' => [
            'active' => Loan::query()->where('book_id', $book)->active()->count(),
            'total' => Loan::query()->where('book_id', $book)->count(),
        ]]);
    }
}
