<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

/**
 * GET / : status va API konsol sahifasi (D-30). Tokensiz ochiq, biznes funksiyasi yo'q:
 * barcha amallar faqat REST API orqali bajariladi.
 */
class ConsoleController extends Controller
{
    public function __invoke(): View
    {
        return view('console', [
            'version' => config('library.version'),
            'repo' => 'theaxmedovv/payfast-flux-devops',
            'groups' => $this->groups(),
            'rules' => $this->rules(),
        ]);
    }

    /**
     * @return array<int, array{title: string, icon: string, rows: array<int, array{0: string, 1: string, 2: string, 3: bool}>}>
     */
    private function groups(): array
    {
        return [
            [
                'title' => 'Kitoblar',
                'icon' => 'book',
                'rows' => [
                    ['GET', '/api/v1/books', "Ro'yxat va qidiruv (?q=, page, per_page)", true],
                    ['POST', '/api/v1/books', "Kitob qo'shish", true],
                    ['GET', '/api/v1/books/{id}', 'Bitta kitob', true],
                    ['PATCH', '/api/v1/books/{id}', 'Kitobni tahrirlash', true],
                    ['DELETE', '/api/v1/books/{id}', "Kitobni o'chirish", true],
                ],
            ],
            [
                'title' => "A'zolar",
                'icon' => 'users',
                'rows' => [
                    ['GET', '/api/v1/members', "A'zolar ro'yxati", true],
                    ['POST', '/api/v1/members', "A'zo qo'shish", true],
                    ['GET', '/api/v1/members/{id}', "Bitta a'zo va aktiv berilmalar soni", true],
                    ['PATCH', '/api/v1/members/{id}', 'Tahrirlash va bloklash', true],
                    ['DELETE', '/api/v1/members/{id}', "A'zoni o'chirish", true],
                    ['GET', '/api/v1/members/{id}/loans', "A'zoning berilmalari", true],
                    ['GET', '/api/v1/members/{id}/fines', "A'zoning jarimalari", true],
                ],
            ],
            [
                'title' => 'Berilmalar',
                'icon' => 'repeat',
                'rows' => [
                    ['GET', '/api/v1/loans?status=active', "Berilmalar ro'yxati (active, returned, overdue)", true],
                    ['POST', '/api/v1/loans', 'Kitob berish', true],
                    ['POST', '/api/v1/loans/{id}/return', 'Kitobni qaytarish va jarimani hisoblash', true],
                ],
            ],
            [
                'title' => 'Jarimalar',
                'icon' => 'banknote',
                'rows' => [
                    ['POST', '/api/v1/fines/{id}/pay', "Jarimani to'langan deb belgilash", true],
                ],
            ],
            [
                'title' => 'Tizim',
                'icon' => 'activity',
                'rows' => [
                    ['GET', '/health', 'Ilova va bazani tekshirish (readiness)', false],
                    ['GET', '/health/live', 'Faqat jarayon tirikligi (liveness)', false],
                ],
            ],
        ];
    }

    /**
     * @return array<int, array{0: string, 1: string, 2: string, 3: string}>
     */
    private function rules(): array
    {
        $max = (int) config('library.max_active_loans');
        $fine = number_format((int) config('library.fine_per_day'), 0, '', ' ');

        return [
            ['BR-1', "Bo'sh nusxasi qolmagan kitob berilmaydi", '409', 'NO_COPIES_AVAILABLE'],
            ['BR-2', "A'zoda bir vaqtda $max tadan ortiq kitob bo'lmaydi", '409', 'LOAN_LIMIT_REACHED'],
            ['BR-3', "Kechikkan har bir kun uchun $fine so'm jarima (Toshkent sanasi), qaytarishda hisoblanadi", '200', "Xato kodi yo'q"],
            ['BR-4', "Noto'g'ri ma'lumot rad etiladi", '422', 'VALIDATION_ERROR'],
            ['BR-5', "Bloklangan a'zoga kitob berilmaydi", '409', 'MEMBER_BLOCKED'],
            ['BR-6', "A'zo bir kitobning ikkinchi nusxasini qaytarmasdan ololmaydi", '409', 'ALREADY_BORROWED'],
            ['BR-7', 'Qaytarilgan kitob qayta qaytarilmaydi', '409', 'ALREADY_RETURNED'],
            ['BR-8', "Aktiv berilmasi bor kitob yoki a'zo o'chirilmaydi", '409', 'HAS_ACTIVE_LOANS'],
            ['BR-9', "total_copies qo'ldagi nusxalar sonidan kam bo'lmaydi", '422', 'VALIDATION_ERROR'],
        ];
    }
}
