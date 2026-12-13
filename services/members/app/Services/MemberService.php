<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Member;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class MemberService
{
    public function __construct(private readonly LoansClient $loans) {}

    /**
     * BR-8: aktiv berilmasi bor a'zo o'chirilmaydi; berilma tarixi bor a'zoni ham o'chirib bo'lmaydi (D-34).
     *
     * Berilmalar boshqa servisda, shuning uchun ikki bosqich (D-44):
     *  1) a'zo "deleting" holatiga o'tadi (alohida tranzaksiyada, darhol ko'rinadi): loans servisi shundan keyin yangi berilma bermaydi;
     *  2) loans servisidan hisob olinadi (u berish bilan bir xil qulfni oladi, yo'ldagi berishni kutadi). Rad etilsa yoki xato bo'lsa,
     *     holat avvalgisiga qaytariladi (kompensatsiya); aks holda a'zo o'chiriladi.
     */
    public function delete(Member $member): void
    {
        $original = DB::transaction(function () use ($member): string {
            $locked = Member::query()->whereKey($member->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status === Member::STATUS_DELETING) {
                throw new BusinessRuleException(
                    'DELETE_IN_PROGRESS',
                    "A'zo hozir o'chirilmoqda",
                    ['member_id' => $locked->id],
                );
            }

            $original = $locked->status;
            $locked->status = Member::STATUS_DELETING;
            $locked->save();

            return $original;
        });

        try {
            $summary = $this->loans->summaryForDeletion($member->getKey());

            if ($summary['active'] > 0) {
                throw new BusinessRuleException(
                    'HAS_ACTIVE_LOANS',
                    "Aktiv berilmasi bor a'zoni o'chirib bo'lmaydi",
                    ['member_id' => $member->getKey(), 'active_loans' => $summary['active']],
                );
            }

            if ($summary['total'] > 0) {
                throw new BusinessRuleException(
                    'HAS_LOAN_HISTORY',
                    "Berilma tarixi bor a'zoni o'chirib bo'lmaydi; uni bloklang",
                    ['member_id' => $member->getKey()],
                );
            }

            Member::query()->whereKey($member->getKey())->delete();
        } catch (Throwable $e) {
            $this->restore($member->getKey(), $original);

            throw $e;
        }
    }

    /**
     * Kompensatsiya: o'chirish bajarilmadi, a'zo avvalgi holatiga qaytadi. Qaytarish o'zi yiqilsa, asl xato yo'qolmasligi
     * uchun u yutiladi va critical log yoziladi (a'zo "deleting" holatida qoladi: qo'lda tuzatiladi, D-44).
     */
    private function restore(int $memberId, string $status): void
    {
        try {
            Member::query()
                ->whereKey($memberId)
                ->where('status', Member::STATUS_DELETING)
                ->update(['status' => $status]);
        } catch (Throwable $e) {
            Log::critical("members: a'zo holatini qaytarib bo'lmadi, 'deleting' holatida qoldi", [
                'member_id' => $memberId,
                'status' => $status,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
