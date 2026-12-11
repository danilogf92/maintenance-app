<?php

namespace App\Modules\Equipment\Queries;

class NinoxAdvisorOptions
{
    public static function all(): array
    {
        $advisors = json_decode(file_get_contents(base_path('data/ninox-sales-advisors.json')), true, 512, JSON_THROW_ON_ERROR);
        natcasesort($advisors);

        return $advisors;
    }
}
