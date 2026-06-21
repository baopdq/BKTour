<?php
// [Dòng 2 - 5]: Hướng dẫn sử dụng file cấu hình mẫu, yêu cầu sao chép thành vnpay_secrets.php và cách thức đăng ký tài khoản VNPAY sandbox.
/**
 * Sao chép file này thành vnpay_secrets.php và điền thông tin từ email VNPAY sandbox.
 * Đăng ký sandbox: https://sandbox.vnpayment.vn/devreg/
 */
// [Dòng 6 - 7]: Định nghĩa các hằng số mẫu cho TMN Code và Hash Secret cần thiết lập để cấu hình kết nối VNPAY.
define('VNPAY_TMN_CODE', 'YOUR_TMN_CODE');
define('VNPAY_HASH_SECRET', 'YOUR_HASH_SECRET');
