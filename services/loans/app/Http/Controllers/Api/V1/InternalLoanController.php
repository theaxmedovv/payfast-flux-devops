<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Loan;
use App\Support\MemberLock;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * Faqat boshqa servislar uchun ichki endpointlar: books (kitob o'chirish, D-41) va members (a'zo o'chirish, D-44).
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

    /** A'zo bo'yicha berilmalar soni (qulfsiz, ko'rsatish uchun). */
    public function summaryForMember(int $member): JsonResponse
    {
        return response()->json(['data' => $this->memberCounts($member)]);
    }

    /**
     * A'zoni o'chirishdan oldingi hisob. Berish bilan bir xil qulfni oladi: yo'ldagi berish tugaguncha kutadi
     * va uning yozgan berilmasi ham hisobga kiradi (D-44).
     */
    public function summaryForMemberDeletion(int $member): JsonResponse
    {
        $counts = DB::transaction(function () use ($member): array {
            MemberLock::acquire($member);

            return $this->memberCounts($member);
        });

        return response()->json(['data' => $counts]);
    }

    /**
     * @return array{active: int, total: int}
     */
    private function memberCounts(int $member): array
    {
        return [
            'active' => Loan::query()->where('member_id', $member)->active()->count(),
            'total' => Loan::query()->where('member_id', $member)->count(),
        ];
    }
}
