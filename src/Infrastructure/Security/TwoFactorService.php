<?php

namespace Jezebel\Infrastructure\Security;

class TwoFactorService
{
    public function generateSecret(int $length = 16): string
    {
        $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; // Base32 alphabet
        $secret = '';
        for ($i = 0; $i < $length; $i++) {
            $secret .= $chars[random_int(0, 31)];
        }
        return $secret;
    }

    public function getQRCodeUrl(string $label, string $secret, string $issuer = 'Jezebel'): string
    {
        // otpauth://totp/Label?secret=SECRET&issuer=Issuer
        return 'otpauth://totp/' . rawurlencode($label) . '?secret=' . $secret . '&issuer=' . rawurlencode($issuer);
    }

    public function verifyCode(string $secret, string $code): bool
    {
        $timeSlice = floor(time() / 30);
        
        // Check current, previous and next time slice to handle small clock skews
        for ($i = -1; $i <= 1; $i++) {
            if ($this->calculateCode($secret, $timeSlice + $i) === $code) {
                return true;
            }
        }
        
        return false;
    }

    private function calculateCode(string $secret, int $timeSlice): string
    {
        $secretKey = $this->base32Decode($secret);
        
        // Pack time into binary string
        $timeBinary = pack('N*', 0) . pack('N*', $timeSlice);
        
        // Generate HMAC-SHA1
        $hash = hash_hmac('sha1', $timeBinary, $secretKey, true);
        
        // Dynamic truncation
        $offset = ord($hash[19]) & 0xf;
        $otpBinary = (
            (ord($hash[$offset]) & 0x7f) << 24 |
            (ord($hash[$offset + 1]) & 0xff) << 16 |
            (ord($hash[$offset + 2]) & 0xff) << 8 |
            (ord($hash[$offset + 3]) & 0xff)
        );
        
        $otp = $otpBinary % 1000000;
        return str_pad((string)$otp, 6, '0', STR_PAD_LEFT);
    }

    private function base32Decode(string $base32): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $base32 = strtoupper($base32);
        $result = '';
        $buffer = 0;
        $bufferLength = 0;

        for ($i = 0; $i < strlen($base32); $i++) {
            $char = $base32[$i];
            $index = strpos($alphabet, $char);
            if ($index === false) continue;

            $buffer = ($buffer << 5) | $index;
            $bufferLength += 5;

            if ($bufferLength >= 8) {
                $bufferLength -= 8;
                $result .= chr(($buffer >> $bufferLength) & 0xff);
            }
        }

        return $result;
    }
}
