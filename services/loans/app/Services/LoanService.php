<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Fine;
use App\Models\Loan;
use App\Support\MemberLock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Berish va qaytarish. Berilma va jarima bitta bazada (bitta tranzaksiya, D-08);
 * kitob nusxalari books servisida (D-41), a'zo holati members servisida (D-44): ularga HTTP orqali murojaat.
 */
class LoanService
{
    public function __construct(
        private readonly FineCalculator $fines,
        private readonly BooksClient $books,
        private readonly MembersClient $members,
    ) {}

    /**
     * Kitob berish. Tartib: a'zo uchun navbat qulfi olinadi (MemberLock), members servisidan a'zo holati o'qiladi (BR-5),
     * limit va takror tekshiriladi (BR-2, BR-6), books servisida nusxa band qilinadi (BR-1), oxirida berilma yoziladi.
     * Berilma yozilmasa, band qilingan nusxa qaytariladi (kompensatsiya). A'zo holatini loans o'zgartirmaydi, shuning uchun
     * a'zo tomonida kompensatsiya kerak emas.
     */
    public function issue(int $bookId, int $memberId): Loan
    {
        $reserved = false;

        try {
            return DB::transaction(function () use ($bookId, $memberId, &$reserved) {
                // A'zoning so'rovlari navbat bilan bajariladi; boshqa a'zolar kutmaydi.
                MemberLock::acquire($memberId);

                // Holat qulf olingandan keyin o'qiladi: o'chirish boshlangan bo'lsa, "deleting" ko'rinadi.
                $member = $this->members->find($memberId);

                if ($member === null || $member['status'] === 'deleting') {
                    throw ValidationException::withMessages([
                        'member_id' => [trans('validation.exists', ['attribute' => 'member_id'])],
                    ]);
                }

                if ($member['status'] === 'blocked') {
                    throw new BusinessRuleException(
                        'MEMBER_BLOCKED',
                        "A'zo bloklangan, unga kitob berilmaydi",
                        ['member_id' => $memberId],
                    );
                }

                $activeLoans = Loan::query()->where('member_id', $memberId)->active()->count();
                $max = (int) config('library.max_active_loans');

                if ($activeLoans >= $max) {
                    throw new BusinessRuleException(
                        'LOAN_LIMIT_REACHED',
                        "A'zoda bir vaqtda $max tadan ortiq kitob bo'lishi mumkin emas",
                        ['member_id' => $memberId, 'active_loans' => $activeLoans, 'max_active_loans' => $max],
                    );
                }

                $alreadyBorrowed = Loan::query()
                    ->where('member_id', $memberId)
                    ->where('book_id', $bookId)
                    ->active()
                    ->exists();

                if ($alreadyBorrowed) {
                    throw new BusinessRuleException(
                        'ALREADY_BORROWED',
                        "A'zo bu kitobni hali qaytarmagan",
                        ['member_id' => $memberId, 'book_id' => $bookId],
                    );
                }

                // books servisida atomik band qilish: bo'sh nusxa qolmagan bo'lsa, 409 NO_COPIES_AVAILABLE.
                if (! $this->books->reserve($bookId)) {
                    throw ValidationException::withMessages([
                        'book_id' => [trans('validation.exists', ['attribute' => 'book_id'])],
                    ]);
                }
                $reserved = true;

                $issuedAt = now();

                return Loan::create([
                    'book_id' => $bookId,
                    'member_id' => $memberId,
                    'issued_at' => $issuedAt,
                    // Berilgan kunning Toshkent sanasi + LOAN_DAYS (soat hisobga olinmaydi).
                    'due_date' => $issuedAt->copy()
                        ->setTimezone(config('library.timezone'))
                        ->addDays((int) config('library.loan_days'))
                        ->toDateString(),
                ])->refresh();
            });
        } catch (Throwable $e) {
            // Band qilingan, lekin berilma yozilmagan: nusxani qaytaramiz.
            if ($reserved) {
                $this->compensate($bookId);
            }

            throw $e;
        }
    }

    /**
     * Kitob qaytarish (BR-7). Kechikkan bo'lsa jarima yoziladi (BR-3).
     * Nusxa books servisiga tranzaksiya ichida qaytariladi: chaqiruv muvaffaqiyatsiz bo'lsa, berilma qaytarilmagan holda qoladi.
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

            // Eng oxirgi qadam: bazadagi ishlar tugagach nusxa qaytariladi. Xato bo'lsa, tranzaksiya bekor bo'ladi.
            $this->books->release($loan->book_id);

            return ['loan' => $loan->refresh(), 'fine' => $fine];
        });
    }

    private function compensate(int $bookId): void
    {
        try {
            $this->books->release($bookId);
        } catch (Throwable $e) {
            // Nusxa books'da band qolib ketdi: qo'lda tuzatish uchun ogohlantirish yoziladi (D-41, ma'lum cheklov).
            Log::critical('books: band qilingan nusxani qaytarib bo\'lmadi', ['book_id' => $bookId, 'error' => $e->getMessage()]);
        }
    }
}
