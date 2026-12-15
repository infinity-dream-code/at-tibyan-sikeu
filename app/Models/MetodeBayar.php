<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MetodeBayar extends Model
{
    public static function attributes(): array
    {
        return self::simple();
    }

    /** Label Filter Bank disederhanakan. */
    public static function simple(): array
    {
        return [
            '1140000' => 'Cash',
            '1140001' => 'BMI',
            '1140002' => 'Saldo',
            '1140003' => 'Transfer',
            '1140004' => 'BNI',
            '1140005' => 'BRI',
            '1200001' => 'Beasiswa',
            '1200002' => 'Potongan',
            '1' => 'ATM',
            '2' => 'Teller',
            '3' => 'iBank',
            '4' => 'EDC',
            '5' => 'Mobile',
            '6' => 'Android',
        ];
    }
}
