<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Book;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookService
{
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
     * Qaytarilgan berilmalar tarixi bor kitobni ham o'chirib bo'lmaydi (FK RESTRICT, D-34).
     */
    public function delete(Book $book): void
    {
        DB::transaction(function () use ($book) {
            $locked = Book::query()->whereKey($book->getKey())->lockForUpdate()->firstOrFail();

            $active = $locked->loans()->active()->count();

            if ($active > 0) {
                throw new BusinessRuleException(
                    'HAS_ACTIVE_LOANS',
                    "Aktiv berilmasi bor kitobni o'chirib bo'lmaydi",
                    ['book_id' => $locked->id, 'active_loans' => $active],
                );
            }

            if ($locked->loans()->exists()) {
                throw new BusinessRuleException(
                    'HAS_LOAN_HISTORY',
                    "Berilma tarixi bor kitobni o'chirib bo'lmaydi",
                    ['book_id' => $locked->id],
                );
            }

            $locked->delete();
        });
    }
}
