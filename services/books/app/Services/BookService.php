<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Book;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookService
{
    public function __construct(private readonly LoansClient $loans) {}

    /**
     * Yangi kitob: hamma nusxa bo'sh (available_copies = total_copies).
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Book
    {
        $book = new Book($data);
        $book->available_copies = $book->total_copies;
        $book->save();

        return $book;
    }

    /**
     * Kitobni tahrirlash. BR-9: total_copies hozir qo'ldagi nusxalar sonidan kam bo'lmaydi.
     * Qator qulflanadi, shuning uchun parallel berish/qaytarish bilan poyga bo'lmaydi.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Book $book, array $data): Book
    {
        return DB::transaction(function () use ($book, $data) {
            $locked = Book::query()->whereKey($book->getKey())->lockForUpdate()->firstOrFail();

            if (array_key_exists('total_copies', $data)) {
                $onLoan = $locked->total_copies - $locked->available_copies;

                if ($data['total_copies'] < $onLoan) {
                    throw ValidationException::withMessages([
                        'total_copies' => ["total_copies hozir qo'ldagi nusxalar sonidan ($onLoan) kam bo'lishi mumkin emas"],
                    ]);
                }

                $locked->available_copies = $data['total_copies'] - $onLoan;
            }

            $locked->fill($data)->save();

            return $locked;
        });
    }

    /**
     * BR-8: aktiv berilmasi bor kitob o'chirilmaydi.
     * Qaytarilgan berilmalar tarixi bor kitobni ham o'chirib bo'lmaydi (D-34).
     * Berilmalar loans servisida, shuning uchun ichki so'rov bilan so'raladi (D-41).
     */
    public function delete(Book $book): void
    {
        DB::transaction(function () use ($book) {
            $locked = Book::query()->whereKey($book->getKey())->lockForUpdate()->firstOrFail();

            $loans = $this->loans->summaryForBook($locked->id);

            if ($loans['active'] > 0) {
                throw new BusinessRuleException(
                    'HAS_ACTIVE_LOANS',
                    "Aktiv berilmasi bor kitobni o'chirib bo'lmaydi",
                    ['book_id' => $locked->id, 'active_loans' => $loans['active']],
                );
            }

            if ($loans['total'] > 0) {
                throw new BusinessRuleException(
                    'HAS_LOAN_HISTORY',
                    "Berilma tarixi bor kitobni o'chirib bo'lmaydi",
                    ['book_id' => $locked->id],
                );
            }

            $locked->delete();
        });
    }

    /**
     * Bitta nusxani band qiladi (BR-1). Atomik yangilash: bitta ham qator o'zgarmasa, bo'sh nusxa qolmagan.
     */
    public function reserve(int $bookId): void
    {
        $updated = Book::query()
            ->whereKey($bookId)
            ->where('available_copies', '>', 0)
            ->update([
                'available_copies' => DB::raw('available_copies - 1'),
                'updated_at' => now(),
            ]);

        if ($updated === 0) {
            if (! Book::query()->whereKey($bookId)->exists()) {
                throw (new ModelNotFoundException)->setModel(Book::class, [$bookId]);
            }

            throw new BusinessRuleException(
                'NO_COPIES_AVAILABLE',
                "Bu kitobning bo'sh nusxasi qolmagan",
                ['book_id' => $bookId, 'available_copies' => 0],
            );
        }
    }

    /**
     * Bitta nusxani qaytaradi. Kitob o'chirilgan bo'lsa, hech narsa o'zgarmaydi.
     */
    public function release(int $bookId): void
    {
        Book::query()->whereKey($bookId)->update([
            'available_copies' => DB::raw('available_copies + 1'),
            'updated_at' => now(),
        ]);
    }
}
