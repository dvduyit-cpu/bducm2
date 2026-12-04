<?php

namespace App\Support;

class AdministrativeAttendancePolicy
{
    public const SHIFTS = [
        ['name'=>'Sáng', 'in_open'=>'07:00', 'in_close'=>'10:59', 'out_open'=>'11:00', 'out_close'=>'11:59', 'day_credit'=>'0.5'],
        ['name'=>'Chiều', 'in_open'=>'12:00', 'in_close'=>'13:00', 'out_open'=>'17:00', 'out_close'=>'23:59', 'day_credit'=>'0.5'],
    ];
}
