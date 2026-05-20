<?php
/**
 * Giữ đường dẫn cũ; gọi bản chuẩn ở thư mục gốc.
 */
define('NO_HTML_CONTENT_TYPE', true);
require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/captcha-image-output.php';
captcha_emit_image_response();
