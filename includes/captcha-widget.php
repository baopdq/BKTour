<?php
/**
 * Khối nhập CAPTCHA (ảnh + nút làm mới + ô nhập).
 * Biến tùy chọn: $captchaFieldId (id duy nhất cho thẻ img), $captchaBust (số cache-bust).
 */
if (!defined('SITE_URL')) {
    return;
}
$captchaFieldId = isset($captchaFieldId) ? (string) $captchaFieldId : 'captchaImg';
$captchaBust = isset($captchaBust) ? (int) $captchaBust : time();
$captchaSrc = SITE_URL . '/captcha-image.php?t=' . $captchaBust;
?>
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
