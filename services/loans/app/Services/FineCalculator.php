<?php

namespace App\Services;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

/**
 * Jarima hisobi (BR-3, D-07). Sof funksiya: vaqt parametr sifatida beriladi.
 *
 *   kechikish = max(0, qaytarilgan_sana - muddat_sanasi)
 *   jarima    = kechikish * FINE_PER_DAY
 *
 * Sanalar Asia/Tashkent kalendar sanalari; soat va daqiqalar hisobga olinmaydi.
 */
class FineCalculator
{
    public function __construct(
        private readonly ?int $ratePerDay = null,
        private readonly ?string $timezone = null,
    ) {}

    /**
     * Qaytarilgan vaqt (istalgan mintaqada) Toshkent sanasiga o'tkaziladi va muddat sanasi bilan solishtiriladi.
     *
     * @param  DateTimeInterface  $dueDate  Muddat sanasi (kalendar sana; soat ahamiyatsiz)
     */
    public function overdueDays(DateTimeInterface $dueDate, DateTimeInterface $returnedAt): int
    {
        $zone = new DateTimeZone($this->timezone());

        $returnedDay = (new DateTimeImmutable('@'.$returnedAt->getTimestamp()))
            ->setTimezone($zone)
            ->format('Y-m-d');
        $dueDay = $dueDate->format('Y-m-d');

        $diff = (new DateTimeImmutable($dueDay.' 00:00:00', new DateTimeZone('UTC')))
            ->diff(new DateTimeImmutable($returnedDay.' 00:00:00', new DateTimeZone('UTC')));

        return $diff->invert ? 0 : $diff->days;
    }

    public function amount(int $daysOverdue): int
    {
        return max(0, $daysOverdue) * $this->ratePerDay();
    }

    public function ratePerDay(): int
    {
        return $this->ratePerDay ?? (int) config('library.fine_per_day');
    }

    private function timezone(): string
    {
        return $this->timezone ?? (string) config('library.timezone');
    }
}
