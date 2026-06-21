<?php
// [Dòng 2 - 2]: Nạp tệp cấu hình hệ thống bao gồm cấu hình chung, cơ sở dữ liệu và các hàm bổ trợ
require_once __DIR__ . '/../includes/config.php';

// [Dòng 4 - 6]: Kiểm tra xem người dùng đã đăng nhập hay chưa. Nếu chưa, chuyển hướng về trang đăng nhập quản lý
if (!isLoggedIn()) {
    redirect(SITE_URL . '/quan-ly.php');
}
// [Dòng 7 - 7]: Chuyển hướng người dùng đã đăng nhập đến trang chủ tương ứng với vai trò của họ (ví dụ: điều phối, đối tác, nhà xe)
redirect_to_role_home();
