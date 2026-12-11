<?php

namespace App\Modules\Equipment\Import;

use App\Models\User;
use App\Modules\Equipment\Models\Equipment;

class ReceivedAssignment
{
    public function apply(Equipment $equipment, array $source): void
    {
        $advisor = $source['sales_advisor'] ?? null;
        $email = $source['sales_advisor_email'] ?? (is_array($advisor) ? ($advisor['email'] ?? null) : $advisor);
        if (!$equipment->sales_advisor_id && is_string($email) && filter_var(trim($email), FILTER_VALIDATE_EMAIL)) {
            $matches = User::where('is_active', true)->whereRaw('lower(email) = ?', [mb_strtolower(trim($email))])->limit(2)->pluck('id');
            if ($matches->count() === 1) {
                $equipment->sales_advisor_id = $matches->first();
            }
        }

        if ($equipment->isDirty()) {
            $equipment->lock_version++;
            $equipment->save();
        }
    }
}
