<?php
/**
 * Giữ đường dẫn cũ; gọi bản chuẩn ở thư mục gốc.
 */
// [Dòng 5 - 8]: Thiết lập định nghĩa ngăn xuất mã HTML, nạp cấu hình và thư viện tạo mã CAPTCHA, sau đó gọi hàm captcha_emit_image_response() để xuất trực tiếp tệp hình ảnh CAPTCHA ra trình duyệt.
define('NO_HTML_CONTENT_TYPE', true);
require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/captcha-image-output.php';
captcha_emit_image_response();
