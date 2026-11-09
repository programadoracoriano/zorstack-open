<?php

namespace App\Service\Security;

use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;

class TotpService
{
    private int $period;
    private int $digits;
    private string $algorithm;

    public function __construct(
        int $period = 30,      // Code changes every 30 seconds
        int $digits = 6,        // 6-digit codes
        string $algorithm = 'sha1',  // SHA-1 is standard for TOTP
    ) {
        $this->period = $period;
        $this->digits = $digits;
        $this->algorithm = $algorithm;
    }

    /**
     * Generate a cryptographically secure random Base32 secret (RFC 4648).
     *
     * @param positive-int $length Number of Base32 characters (32 chars = 160 bits)
     */
    public function generateSecret(int $length = 32): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $bytes = random_bytes($length);
        $secret = '';

        for ($i = 0; $i < $length; ++$i) {
            $secret .= $alphabet[\ord($bytes[$i]) & 31];
        }

        return $secret;
    }

    /**
     * Generate a TOTP code for a given secret and timestamp.
     */
    public function getCode(string $secret, ?int $timestamp = null): string
    {
        $timestamp = $timestamp ?? time();
        $counter = intdiv($timestamp, $this->period);
        $secretKey = $this->base32Decode($secret);

        // Pack counter as 64-bit big-endian
        $binaryCounter = pack('N*', 0).pack('N*', $counter);

        // Generate HMAC hash
        $hash = hash_hmac($this->algorithm, $binaryCounter, $secretKey, true);

        // Dynamic truncation (RFC 4226)
        $offset = \ord(substr($hash, -1)) & 0x0F;
        /** @var array{1: int} $unpacked */
        $unpacked = unpack('N', substr($hash, $offset, 4));
        $truncatedHash = $unpacked[1] & 0x7FFFFFFF;

        // Extract digits
        $code = $truncatedHash % (10 ** $this->digits);

        return str_pad((string) $code, $this->digits, '0', \STR_PAD_LEFT);
    }

    /**
     * Verify a TOTP code with timing window tolerance.
     *
     * @param string $secret The user's TOTP secret
     * @param string $code   The code to verify
     * @param int    $window Number of periods to check before/after current time
     */
    public function verifyCode(string $secret, string $code, int $window = 1): bool
    {
        $now = time();
        $code = preg_replace('/\s+/', '', $code) ?? '';

        if ('' === $code) {
            return false;
        }

        // Check current time period plus/minus window
        for ($i = -$window; $i <= $window; ++$i) {
            $timestamp = $now + ($i * $this->period);
            if (hash_equals($this->getCode($secret, $timestamp), $code)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Generate the otpauth:// URI for QR code scanning.
     */
    public function getProvisioningUri(
        string $label,
        string $issuer,
        string $secret,
    ): string {
        $label = rawurlencode($label);
        $issuerEncoded = rawurlencode($issuer);

        return \sprintf(
            'otpauth://totp/%s:%s?secret=%s&issuer=%s&period=%d&digits=%d&algorithm=%s',
            $issuerEncoded,
            $label,
            $secret,
            $issuerEncoded,
            $this->period,
            $this->digits,
            strtoupper($this->algorithm)
        );
    }

    /**
     * Generate an SVG QR code Data URI (`data:image/svg+xml;base64,...`).
     */
    public function generateInlineSvgQr(string $data, int $size = 200): string
    {
        $writer = new SvgWriter();
        $qrCode = new QrCode(
            data: $data,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: $size,
            margin: 8
        );

        $result = $writer->write($qrCode);

        return $result->getDataUri();
    }

    /**
     * Decode a base32-encoded string to binary.
     */
    private function base32Decode(string $secret): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $secret = strtoupper($secret);
        $secret = preg_replace('/[^A-Z2-7]/', '', $secret) ?? '';

        $bits = '';
        $value = 0;
        $bitCount = 0;

        for ($i = 0, $len = \strlen($secret); $i < $len; ++$i) {
            $char = $secret[$i];
            $index = strpos($alphabet, $char);
            if (false === $index) {
                continue;
            }

            $value = ($value << 5) | $index;
            $bitCount += 5;

            if ($bitCount >= 8) {
                $bitCount -= 8;
                $bits .= \chr(($value >> $bitCount) & 0xFF);
            }
        }

        return $bits;
    }
}
