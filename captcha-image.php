<?php
/**
 * CAPTCHA — URL gốc (tránh một số cấu hình chặn thư mục /php/).
 */

// [Dòng 5 - 5]: Định nghĩa hằng số NO_HTML_CONTENT_TYPE để vô hiệu hóa việc tự động tạo/xuất HTML từ file cấu hình.
define('NO_HTML_CONTENT_TYPE', true);

// [Dòng 6 - 8]: Nhập các tệp cấu hình và chức năng tạo ảnh captcha, sau đó thực hiện gọi hàm để tạo và gửi ảnh captcha về trình duyệt.
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/captcha-image-output.php';
captcha_emit_image_response();

