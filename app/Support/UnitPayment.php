<?php

namespace App\Support;

/**
 * Aturan VA & tipe pembayaran per kode unit (mst_sekolah.CODE01 / scctcust.CODE01).
 * 101 = closed (tidak bisa cicil), VA 752085
 * 102 = open (bisa cicil), VA 797785
 */
class UnitPayment
{
    public const UNIT_CLOSED = '101';
    public const UNIT_OPEN = '102';

    public const VA_CLOSED = '752085';
    public const VA_OPEN = '797785';

    /** @var array<string, array{va: string, open: bool, label: string}> */
    private const MAP = [
        self::UNIT_CLOSED => [
            'va' => self::VA_CLOSED,
            'open' => false,
            'label' => 'Closed Payment',
        ],
        self::UNIT_OPEN => [
            'va' => self::VA_OPEN,
            'open' => true,
            'label' => 'Open Payment',
        ],
    ];

    public static function normalizeUnitCode(mixed $code): string
    {
        $digits = preg_replace('/\D/', '', (string) $code);

        return $digits === null ? '' : $digits;
    }

    /** @return array{va: string, open: bool, label: string}|null */
    public static function rules(mixed $unitCode): ?array
    {
        $code = self::normalizeUnitCode($unitCode);
        if ($code === '') {
            return null;
        }

        return self::MAP[$code] ?? null;
    }

    public static function vaPrefix(mixed $unitCode, string $default = self::VA_OPEN): string
    {
        return self::rules($unitCode)['va'] ?? $default;
    }

    public static function isOpenPayment(mixed $unitCode): bool
    {
        $rules = self::rules($unitCode);
        if ($rules === null) {
            // Default aman: anggap closed jika unit tidak dikenal
            return false;
        }

        return (bool) $rules['open'];
    }

    public static function isClosedPayment(mixed $unitCode): bool
    {
        return !self::isOpenPayment($unitCode);
    }
}
