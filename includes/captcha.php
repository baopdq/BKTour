<?php
/**
 * CAPTCHA dạng mã chữ + số, lưu session, kiểm tra một lần (sau verify sẽ xóa mã).
 */

if (!function_exists('captcha_random_code')) {
    function captcha_random_code(int $len = 6): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $out = '';
        $max = strlen($chars) - 1;
        for ($i = 0; $i < $len; $i++) {
            $out .= $chars[random_int(0, $max)];
        }
        return $out;
    }

    function captcha_set_code(string $code): void
    {
        $_SESSION['captcha_code'] = $code;
    }

    /**
     * So khớp mã người dùng nhập (bỏ khoảng trắng, không phân biệt hoa thường).
     * Luôn xóa mã trong session sau khi gọi (dù đúng hay sai).
     */
    function captcha_verify(?string $userInput): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return false;
        }
        $stored = isset($_SESSION['captcha_code']) ? (string) $_SESSION['captcha_code'] : '';
        unset($_SESSION['captcha_code']);
        if ($stored === '') {
            return false;
        }
        $user = strtoupper(preg_replace('/\s+/u', '', trim((string) ($userInput ?? ''))));
        $storedUp = strtoupper($stored);
        if ($user === '' || $storedUp === '') {
            return false;
        }
        return hash_equals($storedUp, $user);
    }
}
