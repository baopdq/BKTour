<?php
// [Dòng 2 - 7]: Nạp tệp cấu hình hệ thống và kiểm tra quyền đăng nhập của người dùng.
require_once __DIR__ . '/includes/config.php';

if (!isLoggedIn()) {
    redirect(SITE_URL . '/dang-nhap.php');
}

// [Dòng 8 - 22]: Nhận mã đơn đặt hàng qua GET, thực hiện kết nối CSDL và truy vấn đơn đặt hàng tương ứng thuộc sở hữu của người dùng hiện tại để đánh giá.
$conn = getConnection();
$booking_id = (int) ($_GET['booking_id'] ?? 0);
$user_id = (int) $_SESSION['user_id'];

$booking = $conn->query(
    "SELECT b.*, t.ten_tour, lk.ngay_khai_hanh
     FROM tbl_booking b
     INNER JOIN tbl_tour t ON b.Tour_ID = t.Tour_ID
     LEFT JOIN tbl_departure_schedule lk ON b.schedule_id = lk.id
     WHERE b.B_ID = $booking_id AND b.Cu_ID = $user_id LIMIT 1"
)->fetch_assoc();

if (!$booking) {
    redirect(SITE_URL . '/dat-tour-cua-toi.php');
}

// [Dòng 24 - 36]: Ràng buộc kiểm tra tính hợp lệ của thao tác đánh giá: Đơn hàng phải có trạng thái 'completed' (đã hoàn thành), chưa có đánh giá nào được gửi trước đó, và ngày đi thực tế không được lớn hơn ngày hiện tại.
if (($booking['trang_thai_don'] ?? '') !== 'completed') {
    redirect(SITE_URL . '/chi-tiet-don-dat.php?id=' . $booking_id);
}

$ex = $conn->query('SELECT id FROM tbl_tour_review WHERE B_ID = ' . $booking_id . ' LIMIT 1');
if ($ex && $ex->num_rows > 0) {
    redirect(SITE_URL . '/chi-tiet-don-dat.php?id=' . $booking_id);
}

$tourDate = !empty($booking['ngay_khai_hanh']) ? $booking['ngay_khai_hanh'] : null;
if ($tourDate && strtotime($tourDate) > strtotime('today')) {
    redirect(SITE_URL . '/chi-tiet-don-dat.php?id=' . $booking_id);
}

// [Dòng 38 - 51]: Xử lý POST biểu mẫu đánh giá: Kiểm duyệt số sao (1-5), lưu nhận xét vào bảng `tbl_tour_review`, chạy hàm tính toán cập nhật lại số sao trung bình của tour và chuyển hướng người dùng về trang chi tiết đơn.
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sao = (int) ($_POST['sao'] ?? 0);
    $nd = trim((string) ($_POST['noi_dung'] ?? ''));
    if ($sao < 1 || $sao > 5) {
        $error = 'Vui lòng chọn số sao từ 1 đến 5.';
    } else {
        $nd_e = $conn->real_escape_string($nd);
        $tid = (int) $booking['Tour_ID'];
        $conn->query("INSERT INTO tbl_tour_review (B_ID, Tour_ID, Cu_ID, sao, noi_dung) VALUES ($booking_id, $tid, $user_id, $sao, '$nd_e')");
        tour_update_avg_rating($conn, $tid);
        redirect(SITE_URL . '/chi-tiet-don-dat.php?id=' . $booking_id);
    }
}

// [Dòng 53 - 55]: Thiết lập tiêu đề trang và nạp tệp header chung.
$pageTitle = 'Đánh giá tour';
require __DIR__ . '/includes/header.php';
?>

<!-- [Dòng 57 - 76]: Giao diện HTML biểu mẫu gửi đánh giá của Tour bao gồm việc lựa chọn số sao (dropdown từ 5 đến 1 sao), ô soạn thảo nhận xét văn bản và nút gửi. -->
<div class="container" style="margin: 100px auto; max-width: 560px;">
    <h1 style="margin-bottom: 8px;">Đánh giá tour</h1>
    <p style="color: var(--text-muted); margin-bottom: 24px;"><?= sanitize($booking['ten_tour']) ?></p>

    <?php if ($error !== ''): ?>
        <div style="background:#f8d7da;padding:12px;border-radius:8px;margin-bottom:16px;"><?= sanitize($error) ?></div>
    <?php endif; ?>

    <form method="post" style="background:var(--white);border:1px solid var(--border);border-radius:var(--radius);padding:24px;">
        <label style="display:block;font-weight:600;margin-bottom:10px;">Số sao</label>
        <select name="sao" style="width:100%;padding:10px;margin-bottom:16px;border:1px solid var(--border);border-radius:8px;">
            <?php for ($i = 5; $i >= 1; $i--): ?>
                <option value="<?= $i ?>"><?= $i ?> sao</option>
            <?php endfor; ?>
        </select>
        <label style="display:block;font-weight:600;margin-bottom:10px;">Nhận xét (tuỳ chọn)</label>
        <textarea name="noi_dung" rows="4" style="width:100%;padding:10px;border:1px solid var(--border);border-radius:8px;margin-bottom:16px;"></textarea>
        <button type="submit" class="btn-primary" style="width:100%;padding:12px;">Gửi đánh giá</button>
    </form>
</div>

<?php
// [Dòng 78 - 79]: Nạp tệp footer chung và đóng kết nối cơ sở dữ liệu.
require __DIR__ . '/includes/footer.php';
$conn->close();
?>

