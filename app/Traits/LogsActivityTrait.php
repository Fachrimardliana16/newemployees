<?php

namespace App\Traits;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

trait LogsActivityTrait
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logExcept([
                'password',
                'remember_token',
                'id_number',
                'familycard_number',
                'npwp_number',
                'bank_account_number',
                'bpjs_tk_number',
                'bpjs_kes_number',
                'rek_dplk_pribadi',
                'rek_dplk_bersama',
                'dapenma_number',
                'dapenma_phdp',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
