<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Member;
use Illuminate\Support\Facades\DB;

class MemberService
{
    /**
     * BR-8: aktiv berilmasi bor a'zo o'chirilmaydi.
     * Berilma tarixi bor a'zoni ham o'chirib bo'lmaydi (FK RESTRICT, D-34); bunday a'zoni bloklash mumkin.
     */
    public function delete(Member $member): void
    {
        DB::transaction(function () use ($member) {
            $locked = Member::query()->whereKey($member->getKey())->lockForUpdate()->firstOrFail();

            $active = $locked->loans()->active()->count();

            if ($active > 0) {
                throw new BusinessRuleException(
                    'HAS_ACTIVE_LOANS',
                    "Aktiv berilmasi bor a'zoni o'chirib bo'lmaydi",
                    ['member_id' => $locked->id, 'active_loans' => $active],
                );
            }

            if ($locked->loans()->exists()) {
                throw new BusinessRuleException(
                    'HAS_LOAN_HISTORY',
                    "Berilma tarixi bor a'zoni o'chirib bo'lmaydi; uni bloklang",
                    ['member_id' => $locked->id],
                );
            }

            $locked->delete();
        });
    }
}
