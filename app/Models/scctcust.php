<?php

namespace App\Models;

use App\Support\UnitPayment;
use Illuminate\Database\Eloquent\Model;

class scctcust extends Model
{
    protected $connection = "DATA_MYSQL";

    protected $table = 'scctcust';

    protected $primaryKey = 'CUSTID';

    public $timestamps = false;

    public $incrementing = false;

    /**
     * VA unit 101 (closed) — prefix 752085.
     */
    public static function showVAMTS($nis): string
    {
        return self::formatVA(UnitPayment::VA_CLOSED, $nis);
    }

    /**
     * VA unit 102 (open) — prefix 797785.
     */
    public static function showVAMA($nis): string
    {
        return self::formatVA(UnitPayment::VA_OPEN, $nis);
    }

    public static function showVASpp($nis, mixed $unitCode = null): string
    {
        return self::showVA($nis, $unitCode);
    }

    public static function showVASaku($nis, mixed $unitCode = null): string
    {
        return self::showVA($nis, $unitCode);
    }

    /**
     * Generate VA by unit CODE01 (mst_sekolah): 101→752085, 102→797785.
     */
    public static function showVA($nis, mixed $unitCode = null): string
    {
        $prefix = UnitPayment::vaPrefix($unitCode, UnitPayment::VA_OPEN);

        return self::formatVA($prefix, $nis);
    }

    public static function formatVA(string $prefix, mixed $nis): string
    {
        $digits = preg_replace('/\D/', '', (string) $nis);
        if ($digits === '' || $digits === '-') {
            return '';
        }

        return $prefix . str_pad($digits, 10, '0', STR_PAD_LEFT);
    }

    public static function nextCustId(): int
    {
        $max = self::query()->max('CUSTID');

        return ((int) $max) + 1;
    }

    protected $guarded = [];
}
