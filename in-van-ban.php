<?php
// [Dòng 1 - 5]: Định nghĩa hằng số tắt giao diện mặc định, nạp cấu hình và thư viện xử lý tài liệu tour du lịch.
define('NO_HTML_CONTENT_TYPE', true);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/tour_documents.php';

// [Dòng 6 - 8]: Kiểm tra quyền đăng nhập của người dùng; chuyển hướng về trang dang-nhap.php nếu chưa đăng nhập.
if (!isLoggedIn()) {
    redirect(SITE_URL . '/dang-nhap.php');
}

// [Dòng 10 - 18]: Lấy và làm sạch các tham số loại văn bản và ID đơn đặt tour từ URL. Trả về mã lỗi 400 nếu dữ liệu không hợp lệ.
$ma = trim((string) ($_GET['loai'] ?? $_GET['ma'] ?? ''));
$bookingId = (int) ($_GET['booking_id'] ?? $_GET['id'] ?? 0);

if ($ma === '' || $bookingId <= 0) {
    http_response_code(400);
    echo 'Thiếu tham số loai và booking_id.';
    exit;
}

// [Dòng 19 - 25]: Thiết lập kết nối cơ sở dữ liệu và xác định đường dẫn quay lại (back URL) an toàn tương ứng với vai trò của tài khoản (Admin/Điều phối hoặc Khách hàng).
$conn = getConnection();
$fallback = SITE_URL . '/van-ban-don-dat.php?id=' . $bookingId;
if (isAdmin() || current_user_role() === 'dieu_phoi') {
    $fallback = SITE_URL . '/admin/van-ban-tour.php?booking_id=' . $bookingId;
}
$backUrl = tour_documents_safe_return($_GET['return'] ?? '', $fallback);

// [Dòng 26 - 32]: Thực hiện biên dịch và hiển thị nội dung tài liệu đầy đủ (full). Nếu không tìm thấy hoặc không có quyền, trả về mã lỗi 403.
$html = tour_document_render($conn, $ma, $bookingId, 'full', $backUrl);
if ($html === null) {
    http_response_code(403);
    echo 'Không thể hiển thị văn bản (không tồn tại hoặc không có quyền).';
    echo ' <a href="' . htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') . '">Quay lại</a>';
    exit;
}

// [Dòng 34 - 36]: Thiết lập Content-Type là HTML định dạng UTF-8 và xuất toàn bộ mã HTML của tài liệu.
header('Content-Type: text/html; charset=UTF-8');
echo $html;
