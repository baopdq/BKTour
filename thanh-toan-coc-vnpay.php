<?php
// [Dòng 1 - 7]: Nạp cấu hình hệ thống và thư viện tích hợp VNPAY, kiểm tra đăng nhập người dùng; nếu chưa đăng nhập thì chuyển về trang đăng nhập.
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/vnpay.php';

if (!isLoggedIn()) {
    redirect(SITE_URL . '/dang-nhap.php');
}

// [Dòng 9 - 17]: Lấy mã đơn hàng từ tham số GET và kiểm tra xem cấu hình thông số bí mật VNPAY đã tồn tại chưa.
$ma_don = trim((string) ($_GET['ma_don'] ?? ''));
if ($ma_don === '') {
    redirect(SITE_URL . '/dat-tour-cua-toi.php');
}

if (!vnpay_is_configured()) {
    $_SESSION['vnpay_notice'] = 'Chưa cấu hình VNPAY. Sao chép includes/vnpay_secrets.sample.php thành includes/vnpay_secrets.php và điền TMN + HashSecret từ sandbox.';
    redirect(SITE_URL . PUBLIC_XAC_NHAN_DAT . '?ma_don=' . rawurlencode($ma_don));
}

// [Dòng 19 - 28]: Lấy kết nối cơ sở dữ liệu, truy vấn lấy thông tin đơn đặt tour theo mã và xác minh tính chính chủ của đơn đặt.
$conn = getConnection();
$ma_esc = $conn->real_escape_string($ma_don);
$booking = $conn->query(
    "SELECT B_ID, Cu_ID, ma_don, Tour_ID, tong_tien, tien_coc, trang_thai_don, trang_thai_tt FROM tbl_booking WHERE ma_don = '$ma_esc' LIMIT 1"
)->fetch_assoc();

if (!$booking || (int) $booking['Cu_ID'] !== (int) $_SESSION['user_id']) {
    $conn->close();
    redirect(SITE_URL . '/dat-tour-cua-toi.php');
}

// [Dòng 30 - 44]: Xử lý tính toán lại số tiền cọc (nếu chưa lưu trong đơn) dựa trên quy định phần trăm cọc của tour đó và cập nhật lại vào DB.
$coc = (int) round((float) ($booking['tien_coc'] ?? 0));
if ($coc <= 0 && (float) ($booking['tong_tien'] ?? 0) > 0 && ($booking['trang_thai_tt'] ?? '') === 'chua_thanh_toan') {
    $tour_id = (int) $booking['Tour_ID'];
    $tour = $conn->query("SELECT * FROM tbl_tour WHERE Tour_ID = $tour_id")->fetch_assoc();
    if ($tour) {
        $dep = booking_compute_deposit_amounts($conn, $tour, (float) $booking['tong_tien']);
        $coc = (int) $dep['coc'];
        $con_lai = (int) $dep['con_lai'];
        $pct = (float) $dep['pct'];
        
        $bid = (int) $booking['B_ID'];
        $conn->query("UPDATE tbl_booking SET tien_coc = $coc, tien_con_lai = $con_lai, coc_phan_tram_ap_dung = $pct WHERE B_ID = $bid");
    }
}

// [Dòng 45 - 59]: Kiểm tra điều kiện hợp lệ để thanh toán cọc (số tiền cọc > 0, trạng thái đơn không phải đã hủy, trạng thái thanh toán là chưa thanh toán).
if ($coc <= 0) {
    $conn->close();
    redirect(SITE_URL . PUBLIC_CHI_TIET_DON_DAT . '?id=' . (int) $booking['B_ID']);
}

if (($booking['trang_thai_don'] ?? '') === 'cancelled') {
    $_SESSION['vnpay_notice'] = 'Đơn đã hủy, không thể thanh toán cọc.';
    $conn->close();
    redirect(SITE_URL . PUBLIC_CHI_TIET_DON_DAT . '?id=' . (int) $booking['B_ID']);
}

if (($booking['trang_thai_tt'] ?? '') !== 'chua_thanh_toan') {
    $conn->close();
    redirect(SITE_URL . PUBLIC_CHI_TIET_DON_DAT . '?id=' . (int) $booking['B_ID']);
}

// [Dòng 61 - 68]: Tạo đường dẫn phản hồi (return URL) và gọi hàm sinh liên kết thanh toán VNPAY từ thư viện helper.
$returnAbs = rtrim(SITE_URL, '/') . '/vnpay-return.php';
$orderInfo = 'Coc dat tour ' . $ma_don;
$url = vnpay_create_payment_url($ma_don, $coc, $orderInfo, $returnAbs, 'vn');
if ($url === null) {
    $_SESSION['vnpay_notice'] = 'Không tạo được liên kết thanh toán VNPAY.';
    $conn->close();
    redirect(SITE_URL . PUBLIC_XAC_NHAN_DAT . '?ma_don=' . rawurlencode($ma_don));
}

// [Dòng 70 - 80]: Lưu trữ đường dẫn quay lại sau thanh toán vào Session để định vị nơi chuyển hướng khách hàng sau khi thanh toán xong và thực hiện chuyển hướng.
$returnCtx = trim((string) ($_GET['return'] ?? ''));
if ($returnCtx === 'don') {
    $_SESSION['vnpay_after_pay'] = rtrim(SITE_URL, '/') . PUBLIC_CHI_TIET_DON_DAT . '?id=' . (int) $booking['B_ID'] . '&coc_paid=1';
} else {
    $_SESSION['vnpay_after_pay'] = rtrim(SITE_URL, '/') . PUBLIC_XAC_NHAN_DAT . '?ma_don=' . rawurlencode($ma_don) . '&dat_tour=1';
}
$conn->close();

header('Location: ' . $url);
exit();
