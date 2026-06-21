<?php
/**
 * Xuất ảnh CAPTCHA (PNG nếu có GD, không thì SVG).
 * Luôn dùng output buffering để không lẫn byte cảnh báo PHP vào ảnh.
 */
// [Dòng 6 - 20]: Định nghĩa hàm captcha_emit_image_response dọn sạch bộ đệm đầu ra (output buffer) để tránh lỗi byte thừa, tạo mã captcha mới và quyết định sinh ảnh dạng PNG hoặc SVG tùy theo môi trường PHP.
function captcha_emit_image_response(): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    $code = captcha_random_code(6);
    captcha_set_code($code);

    if (extension_loaded('gd') && function_exists('imagecreatetruecolor')) {
        captcha_emit_png($code);
    } else {
        captcha_emit_svg($code);
    }
}

// [Dòng 25 - 72]: Định nghĩa hàm captcha_emit_png thực hiện dựng hình ảnh PNG bằng thư viện GD, vẽ các đường kẻ gây nhiễu, vẽ điểm ảnh và vẽ từng ký tự nghiêng ngả trước khi xuất phản hồi HTTP.
function captcha_emit_png(string $code): void
{
    $w = 200;
    $h = 56;
    $im = @imagecreatetruecolor($w, $h);
    if ($im === false) {
        captcha_emit_svg($code);

        return;
    }

    $bg = imagecolorallocate($im, 227, 242, 253);
    $fg = imagecolorallocate($im, 30, 30, 30);
    $line1 = imagecolorallocate($im, 144, 202, 249);
    $line2 = imagecolorallocate($im, 77, 182, 172);
    $wave = imagecolorallocate($im, 160, 160, 160);
    imagefilledrectangle($im, 0, 0, $w, $h, $bg);

    for ($i = 0; $i < 8; $i++) {
        @imageline($im, mt_rand(0, $w), mt_rand(0, $h), mt_rand(0, $w), mt_rand(0, $h), $line1);
    }
    for ($i = 0; $i < 5; $i++) {
        @imageline($im, mt_rand(0, $w), mt_rand(0, $h), mt_rand(0, $w), mt_rand(0, $h), $line2);
    }
    for ($x = 0; $x < $w; $x++) {
        $y = (int) (28 + sin($x / 12) * 4);
        @imagesetpixel($im, $x, $y, $wave);
    }

    $len = strlen($code);
    $startX = (int) (($w - ($len * 28)) / 2);
    if ($startX < 8) {
        $startX = 8;
    }
    for ($i = 0; $i < $len; $i++) {
        $ch = $code[$i];
        $x = $startX + $i * 28;
        $y = 12 + mt_rand(-3, 4);
        @imagestring($im, 5, $x, $y, $ch, $fg);
    }

    header('Content-Type: image/png');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    @imagepng($im);
    imagedestroy($im);
}

// [Dòng 77 - 114]: Định nghĩa hàm captcha_emit_svg để tạo ảnh vector SVG dạng chữ kèm các đường thẳng nhiễu ngẫu nhiên, áp dụng khi hệ thống thiếu thư viện xử lý ảnh GD.
function captcha_emit_svg(string $code): void
{
    $safe = preg_replace('/[^A-Z0-9]/', '', strtoupper($code));
    if ($safe === '') {
        $safe = 'CAPTCHA';
    }
    $chars = str_split($safe);
    $textEls = '';
    $x = 24;
    foreach ($chars as $i => $ch) {
        $esc = htmlspecialchars($ch, ENT_QUOTES, 'UTF-8');
        $dx = $x + $i * 30 + mt_rand(-2, 2);
        $dy = 36 + mt_rand(-4, 4);
        $rot = mt_rand(-10, 10);
        $textEls .= '<text x="' . $dx . '" y="' . $dy . '" fill="#1a1a1a" font-family="Arial,Helvetica,sans-serif" font-size="22" font-weight="700" transform="rotate(' . $rot . ' ' . $dx . ' ' . $dy . ')">' . $esc . '</text>';
    }
    $lines = '';
    for ($n = 0; $n < 10; $n++) {
        $x1 = mt_rand(0, 200);
        $y1 = mt_rand(0, 56);
        $x2 = mt_rand(0, 200);
        $y2 = mt_rand(0, 56);
        $lines .= '<line x1="' . $x1 . '" y1="' . $y1 . '" x2="' . $x2 . '" y2="' . $y2 . '" stroke="#90caf9" stroke-width="1"/>';
    }

    $svg = '<?xml version="1.0" encoding="UTF-8"?>'
        . '<svg xmlns="http://www.w3.org/2000/svg" width="200" height="56" viewBox="0 0 200 56">'
        . '<rect width="200" height="56" rx="8" fill="#e3f2fd" stroke="#bbdefb"/>'
        . $lines
        . $textEls
        . '</svg>';

    header('Content-Type: image/svg+xml; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    echo $svg;
}
