<?php
/**
 * Khối nhập CAPTCHA (ảnh + nút làm mới + ô nhập).
 * Biến tùy chọn: $captchaFieldId (id duy nhất cho thẻ img), $captchaBust (số cache-bust).
 */
// [Dòng 6 - 8]: Kiểm tra và ngăn chặn việc tải trực tiếp tập tin widget nếu hệ thống chưa cấu hình hoặc nạp config.php (qua hằng số SITE_URL).
if (!defined('SITE_URL')) {
    return;
}

// [Dòng 9 - 11]: Chuẩn bị các biến cấu hình cho widget CAPTCHA như định danh HTML ID, tham số ngẫu nhiên cache-busting và URL sinh ảnh captcha.
$captchaFieldId = isset($captchaFieldId) ? (string) $captchaFieldId : 'captchaImg';
$captchaBust = isset($captchaBust) ? (int) $captchaBust : time();
$captchaSrc = SITE_URL . '/captcha-image.php?t=' . $captchaBust;
?>
<!-- [Dòng 13 - 32]: Khối mã HTML/JS tạo giao diện nhập mã CAPTCHA, hiển thị hình ảnh CAPTCHA, hỗ trợ làm mới hình ảnh khi nhấn nút và ô nhập liệu của người dùng. -->
<div class="form-captcha">
    <label class="form-label" for="<?= htmlspecialchars($captchaFieldId, ENT_QUOTES, 'UTF-8') ?>_input">Mã xác thực</label>
    <div class="captcha-row">
        <div class="captcha-image-wrap">
            <img class="captcha-img" id="<?= htmlspecialchars($captchaFieldId, ENT_QUOTES, 'UTF-8') ?>"
                 src="<?= htmlspecialchars($captchaSrc, ENT_QUOTES, 'UTF-8') ?>"
                 width="200" height="56" alt="Mã xác thực">
        </div>
        <button type="button" class="captcha-refresh" title="Làm mới mã" aria-label="Làm mới mã"
                onclick="var r=this.closest('.captcha-row');var i=r&&r.querySelector('.captcha-img');if(i)i.src='<?= htmlspecialchars(SITE_URL, ENT_QUOTES, 'UTF-8') ?>/captcha-image.php?t='+Date.now();">
            <i class="fas fa-sync-alt"></i>
        </button>
        <div class="captcha-input-wrap">
            <i class="fas fa-shield-alt" aria-hidden="true"></i>
            <input id="<?= htmlspecialchars($captchaFieldId, ENT_QUOTES, 'UTF-8') ?>_input"
                   type="text" name="captcha" required autocomplete="off" maxlength="14"
                   placeholder="Nhập mã" inputmode="text" autocapitalize="characters" spellcheck="false">
        </div>
    </div>
</div>
