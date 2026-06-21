<?php
/**
 * CAPTCHA dạng mã chữ + số, lưu session, kiểm tra một lần (sau verify sẽ xóa mã).
 */

// [Dòng 6 - 16]: Kiểm tra sự tồn tại và định nghĩa hàm captcha_random_code để sinh một chuỗi ký tự ngẫu nhiên bao gồm chữ và số loại bỏ các ký tự dễ gây nhầm lẫn.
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

    // [Dòng 18 - 21]: Định nghĩa hàm captcha_set_code để lưu trữ mã bảo vệ captcha vào biến session của người dùng.
    function captcha_set_code(string $code): void
    {
        $_SESSION['captcha_code'] = $code;
    }

    // [Dòng 27 - 43]: Định nghĩa hàm captcha_verify giúp kiểm tra sự trùng khớp của mã captcha do người dùng nhập với mã lưu trong session, sau đó hủy bỏ mã lưu session để tránh tấn công gửi lại.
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
