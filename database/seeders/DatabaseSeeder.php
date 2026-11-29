<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\Member;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Demo ma'lumot: 20 kitob, 10 a'zo, bir nechta berilma
 * (kamida bittasi kechikkan, bittasi bloklangan a'zoga tegishli).
 * Faqat lokal va CI uchun; production'da ishga tushirilmaydi.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Mavjud ma'lumotga tegmaydi: demo ma'lumot faqat bo'sh bazaga yuklanadi.
        if (Book::query()->exists() || Member::query()->exists()) {
            $this->command?->warn('Baza bo\'sh emas, demo ma\'lumot yuklanmadi. Tozalash: make reset');

            return;
        }

        DB::transaction(function () {
            $books = $this->books();
            $members = $this->members();

            $today = now(config('library.timezone'))->startOfDay();
            $rate = config('library.fine_per_day');

            // 1-a'zo: 5 kun kechikkan aktiv berilma va 2 ta oddiy aktiv berilma.
            $this->issue($books[0], $members[0], now()->subDays(19), $today->copy()->subDays(5));
            $this->issue($books[1], $members[0], now()->subDays(2), $today->copy()->addDays(12));
            $this->issue($books[2], $members[0], now()->subDay(), $today->copy()->addDays(13));

            // 2-a'zo: bitta aktiv berilma.
            $this->issue($books[3], $members[1], now()->subDays(5), $today->copy()->addDays(9));

            // 3-a'zo: o'z vaqtida qaytarilgan berilma.
            $this->issue($books[4], $members[2], now()->subDays(10), $today->copy()->addDays(4), now()->subDays(3));

            // 4-a'zo: kechikib qaytarilgan berilma va to'lanmagan jarima (3 kun).
            $late = $this->issue(
                $books[5],
                $members[3],
                now()->subDays(20),
                $today->copy()->subDays(6),
                $today->copy()->subDays(3)->addHours(10)->utc(),
            );
            Fine::create([
                'loan_id' => $late->id,
                'days_overdue' => 3,
                'rate_per_day' => $rate,
                'amount' => 3 * $rate,
            ]);
        });
    }

    /**
     * @return array<int, Book>
     */
    private function books(): array
    {
        $rows = [
            ["O'tkan kunlar", 'Abdulla Qodiriy', 1926, 3],
            ['Mehrobdan chayon', 'Abdulla Qodiriy', 1929, 2],
            ['Sariq devni minib', "Xudoyberdi To'xtaboyev", 1970, 4],
            ['Shum bola', "G'afur G'ulom", 1936, 2],
            ['Kecha va kunduz', "Cho'lpon", 1936, 3],
            ['Ikki eshik orasi', "O'tkir Hoshimov", 1986, 2],
            ['Dunyoning ishlari', "O'tkir Hoshimov", 1982, 3],
            ["Qutlug' qon", 'Oybek', 1940, 2],
            ['Sarob', 'Abdulla Qahhor', 1937, 1],
            ['Boburnoma', 'Zahiriddin Muhammad Bobur', 1530, 2],
            ['Xamsa', 'Alisher Navoiy', 1485, 3],
            ['Alpomish', 'Xalq dostoni', 1900, 5],
            ['Clean Code', 'Robert C. Martin', 2008, 2],
            ['The Pragmatic Programmer', 'Andrew Hunt', 1999, 2],
            ['Designing Data-Intensive Applications', 'Martin Kleppmann', 2017, 1],
            ['Docker Deep Dive', 'Nigel Poulton', 2016, 3],
            ['Kubernetes Up and Running', 'Brendan Burns', 2017, 2],
            ['Laravel Up and Running', 'Matt Stauffer', 2016, 2],
            ['Site Reliability Engineering', 'Betsy Beyer', 2016, 2],
            ['The Phoenix Project', 'Gene Kim', 2013, 3],
        ];

        $books = [];

        foreach ($rows as $i => [$title, $author, $year, $copies]) {
            $book = new Book([
                'isbn' => sprintf('9789943000%03d', $i + 1),
                'title' => $title,
                'author' => $author,
                'published_year' => $year,
                'total_copies' => $copies,
            ]);
            $book->available_copies = $copies;
            $book->save();
            $books[] = $book;
        }

        return $books;
    }

    /**
     * @return array<int, Member>
     */
    private function members(): array
    {
        $rows = [
            ['Aliyev Anvar', 'anvar@example.com', '+998901112233', 'active'],
            ['Nazarov Sherzod', 'sherzod@example.com', '+998902223344', 'active'],
            ['Sobirova Gulnora', 'gulnora@example.com', '+998903334455', 'active'],
            ['Karimova Dilnoza', 'dilnoza@example.com', '+998904445566', 'active'],
            ['Rahimov Jasur', 'jasur@example.com', '+998905556677', 'active'],
            ['Usmonova Madina', 'madina@example.com', null, 'active'],
            ['Tursunov Bekzod', 'bekzod@example.com', '+998907778899', 'active'],
            ['Yusupova Nodira', 'nodira@example.com', '+998908889900', 'active'],
            ['Aliyev Sardor', 'sardor@example.com', null, 'active'],
            ['Qodirov Otabek', 'otabek@example.com', '+998900001122', 'blocked'],
        ];

        return array_map(
            fn (array $row) => Member::create([
                'full_name' => $row[0],
                'email' => $row[1],
                'phone' => $row[2],
                'status' => $row[3],
            ]),
            $rows,
        );
    }

    private function issue(Book $book, Member $member, mixed $issuedAt, mixed $dueDate, mixed $returnedAt = null): Loan
    {
        $loan = Loan::create([
            'book_id' => $book->id,
            'member_id' => $member->id,
            'issued_at' => $issuedAt,
            'due_date' => $dueDate->toDateString(),
            'returned_at' => $returnedAt,
        ]);

        if ($returnedAt === null) {
            $book->decrement('available_copies');
        }

        return $loan;
    }
}
