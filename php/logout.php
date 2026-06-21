<?php
// [Dòng 2 - 4]: Nạp cấu hình dự án, tiến hành hủy bỏ phiên làm việc hiện tại của người dùng (logout) và chuyển hướng người dùng về trang đăng nhập.
require_once '../includes/config.php';
session_destroy();
redirect(SITE_URL . '/dang-nhap.php');
