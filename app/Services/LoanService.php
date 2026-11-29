<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Book;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\Member;
use Illuminate\Support\Facades\DB;

/**
 * Berish va qaytarish: bitta tranzaksiya, parallel so'rovlarga chidamli (D-08).
 */
class LoanService
{
    public function __construct(private readonly FineCalculator $fines) {}

    /**
     * Kitob berish. Tartib: a'zo qulflanadi (BR-5, BR-2, BR-6), keyin nusxa atomik kamaytiriladi (BR-1).
     */
    public function issue(int $bookId, int $memberId): Loan
    {
        return DB::transaction(function () use ($bookId, $memberId) {
            // A'zoning so'rovlari navbat bilan bajariladi; boshqa a'zolar kutmaydi.
            $member = Member::query()->whereKey($memberId)->lockForUpdate()->firstOrFail();

            if ($member->isBlocked()) {
                throw new BusinessRuleException(
                    'MEMBER_BLOCKED',
                    "A'zo bloklangan, unga kitob berilmaydi",
                    ['member_id' => $member->id],
                );
            }

            $activeLoans = Loan::query()->where('member_id', $member->id)->active()->count();
            $max = (int) config('library.max_active_loans');

            if ($activeLoans >= $max) {
                throw new BusinessRuleException(
                    'LOAN_LIMIT_REACHED',
                    "A'zoda bir vaqtda $max tadan ortiq kitob bo'lishi mumkin emas",
                    ['member_id' => $member->id, 'active_loans' => $activeLoans, 'max_active_loans' => $max],
                );
            }

            $alreadyBorrowed = Loan::query()
                ->where('member_id', $member->id)
                ->where('book_id', $bookId)
                ->active()
                ->exists();

            if ($alreadyBorrowed) {
                throw new BusinessRuleException(
                    'ALREADY_BORROWED',
                    "A'zo bu kitobni hali qaytarmagan",
                    ['member_id' => $member->id, 'book_id' => $bookId],
                );
            }

            // Atomik yangilash: bitta ham qator o'zgarmasa, bo'sh nusxa qolmagan (qulf kerak emas).
            $updated = Book::query()
                ->whereKey($bookId)
                ->where('available_copies', '>', 0)
                ->update([
                    'available_copies' => DB::raw('available_copies - 1'),
                    'updated_at' => now(),
                ]);

            if ($updated === 0) {
                throw new BusinessRuleException(
                    'NO_COPIES_AVAILABLE',
                    "Bu kitobning bo'sh nusxasi qolmagan",
                    ['book_id' => $bookId, 'available_copies' => 0],
                );
            }

            $issuedAt = now();

            return Loan::create([
                'book_id' => $bookId,
                'member_id' => $member->id,
                'issued_at' => $issuedAt,
                // Berilgan kunning Toshkent sanasi + LOAN_DAYS (soat hisobga olinmaydi).
                'due_date' => $issuedAt->copy()
                    ->setTimezone(config('library.timezone'))
                    ->addDays((int) config('library.loan_days'))
                    ->toDateString(),
            ])->refresh();
        });
    }

    /**
     * Kitob qaytarish (BR-7). Kechikkan bo'lsa jarima yoziladi (BR-3).
     *
     * @return array{loan: Loan, fine: ?Fine}
     */
    public function return(int $loanId): array
    {
        return DB::transaction(function () use ($loanId) {
            $loan = Loan::query()->whereKey($loanId)->lockForUpdate()->firstOrFail();

            if ($loan->returned_at !== null) {
                throw new BusinessRuleException(
                    'ALREADY_RETURNED',
                    'Bu kitob allaqachon qaytarilgan',
                    ['loan_id' => $loan->id],
                );
            }

            $returnedAt = now();
            $loan->returned_at = $returnedAt;
            $loan->save();

            Book::query()->whereKey($loan->book_id)->update([
                'available_copies' => DB::raw('available_copies + 1'),
                'updated_at' => $returnedAt,
            ]);

            $days = $this->fines->overdueDays($loan->due_date, $returnedAt);
            $fine = null;

            if ($days > 0) {
                $rate = $this->fines->ratePerDay();

                $fine = Fine::create([
                    'loan_id' => $loan->id,
                    'days_overdue' => $days,
                    'rate_per_day' => $rate,
                    'amount' => $days * $rate,
                ])->refresh();
            }

            return ['loan' => $loan->refresh(), 'fine' => $fine];
        });
    }
}
