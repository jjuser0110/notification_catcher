<?php

namespace App\Services;

/**
 * Builds a Hong Kong FPS payment QR string (EMVCo merchant-presented format).
 *
 *   00 02 01                 payload format
 *   01 02 11                 static QR
 *   26 ..                    FPS account info
 *      00 12 hk.com.hkicl    FPS identifier
 *      01 03 <bank_code>     clearing / bank code, e.g. 935
 *      03 13 +852-XXXXXXXX   mobile number (the bank_account)
 *   52 04 0000               merchant category
 *   53 03 344                currency HKD
 *   54 .. <amount>           2 decimals
 *   58 02 HK / 59 02 NA / 60 02 HK / 61 07 0000000
 *   63 04 <CRC16>            CRC-16/CCITT-FALSE over everything before it
 */
class FpsQr
{
    public const ACCOUNT_PATTERN = '/^\+852-\d{8}$/';

    public static function build(string $bankCode, string $mobile, float|string $amount): string
    {
        $account = self::tlv('00', 'hk.com.hkicl')
            .self::tlv('01', $bankCode)
            .self::tlv('03', $mobile);

        $payload = self::tlv('00', '01')
            .self::tlv('01', '11')
            .self::tlv('26', $account)
            .self::tlv('52', '0000')
            .self::tlv('53', '344')
            .self::tlv('54', number_format((float) $amount, 2, '.', ''))
            .self::tlv('58', 'HK')
            .self::tlv('59', 'NA')
            .self::tlv('60', 'HK')
            .self::tlv('61', '0000000')
            .'6304';

        return $payload.self::crc16($payload);
    }

    private static function tlv(string $tag, string $value): string
    {
        return $tag.str_pad((string) strlen($value), 2, '0', STR_PAD_LEFT).$value;
    }

    /** CRC-16/CCITT-FALSE (poly 0x1021, init 0xFFFF), 4 upper-case hex chars. */
    public static function crc16(string $data): string
    {
        $crc = 0xFFFF;
        $len = strlen($data);
        for ($i = 0; $i < $len; $i++) {
            $crc ^= ord($data[$i]) << 8;
            for ($b = 0; $b < 8; $b++) {
                $crc = ($crc & 0x8000) ? (($crc << 1) ^ 0x1021) : ($crc << 1);
                $crc &= 0xFFFF;
            }
        }
        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }
}
