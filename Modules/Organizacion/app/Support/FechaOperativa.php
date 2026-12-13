<?php

namespace Modules\Organizacion\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;

final class FechaOperativa
{
    public static function hoy(): Carbon
    {
        return Date::today(config('app.business_timezone'));
    }
}
