<?php

namespace App\Services;

/**
 * Time-based one-time passwords (RFC 6238) for authenticator apps, with the
 * base32 secrets those apps expect. No dependencies: the whole algorithm is
 * HMAC-SHA1 over a counter, which is all an authenticator app needs.
 */
class TotpService
{
    public const DIGITS = 6;

    public const PERIOD = 30;

    /** Steps either side of now that are accepted, to allow for a slow clock. */
    public const WINDOW = 1;

    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function generateSecret(int $bytes = 20): string
    {
        return $this->base32Encode(random_bytes($bytes));
    }

    public function code(string $secret, ?int $timestamp = null, int $digits = self::DIGITS): string
    {
        $counter = intdiv($timestamp ?? time(), self::PERIOD);
        $key = $this->base32Decode($secret);

        $binary = pack('N*', 0).pack('N*', $counter);
        $hash = hash_hmac('sha1', $binary, $key, true);
        $offset = ord($hash[19]) & 0x0F;
        $value = ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF);

        return str_pad((string) ($value % (10 ** $digits)), $digits, '0', STR_PAD_LEFT);
    }

    public function verify(string $secret, string $code, int $window = self::WINDOW): bool
    {
        $code = preg_replace('/\D+/', '', $code);
        if (strlen($code) !== self::DIGITS || $secret === '') {
            return false;
        }

        $now = time();
        for ($step = -$window; $step <= $window; $step++) {
            $expected = $this->code($secret, $now + ($step * self::PERIOD));
            if (hash_equals($expected, $code)) {
                return true;
            }
        }

        return false;
    }

    /** The otpauth:// address an authenticator app reads from a QR code or a link. */
    public function provisioningUri(string $secret, string $account, ?string $issuer = null): string
    {
        $issuer = $issuer ?: option('boardTitle');
        $label = rawurlencode($issuer.':'.$account);

        return 'otpauth://totp/'.$label.'?'.http_build_query([
            'secret' => $secret,
            'issuer' => $issuer,
            'algorithm' => 'SHA1',
            'digits' => self::DIGITS,
            'period' => self::PERIOD,
        ]);
    }

    public function base32Encode(string $binary): string
    {
        $bits = '';
        foreach (str_split($binary) as $char) {
            $bits .= str_pad(decbin(ord($char)), 8, '0', STR_PAD_LEFT);
        }

        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $out .= self::ALPHABET[bindec(str_pad($chunk, 5, '0'))];
        }

        return $out;
    }

    public function base32Decode(string $secret): string
    {
        $secret = strtoupper(preg_replace('/[^A-Z2-7]/i', '', $secret));
        $bits = '';
        foreach (str_split($secret) as $char) {
            $bits .= str_pad(decbin(strpos(self::ALPHABET, $char)), 5, '0', STR_PAD_LEFT);
        }

        $out = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $out .= chr(bindec($byte));
            }
        }

        return $out;
    }
}
