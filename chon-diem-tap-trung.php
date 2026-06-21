<?php
// [Dòng 2 - 7]: Nạp tệp cấu hình hệ thống và kiểm tra xem người dùng đã đăng nhập chưa, nếu chưa sẽ chuyển hướng về trang đăng nhập.
require_once __DIR__ . '/includes/config.php';

if (!isLoggedIn()) {
    redirect(SITE_URL . '/dang-nhap.php');
}

// [Dòng 8 - 21]: Khởi tạo kết nối cơ sở dữ liệu, lọc mã đơn đặt hàng nhận từ phương thức GET và truy vấn lấy thông tin chi tiết đơn hàng (bao gồm tên tour). Kiểm tra tính sở hữu đơn của người dùng hiện tại.
$conn = getConnection();
$ma_don = trim((string) ($_GET['ma_don'] ?? ''));
if ($ma_don === '') {
    redirect(SITE_URL . '/dat-tour-cua-toi.php');
}

$ma_esc = $conn->real_escape_string($ma_don);
$booking = $conn->query(
    "SELECT b.*, t.ten_tour FROM tbl_booking b INNER JOIN tbl_tour t ON b.Tour_ID = t.Tour_ID WHERE b.ma_don = '$ma_esc' LIMIT 1"
)->fetch_assoc();

if (!$booking || (int) $booking['Cu_ID'] !== (int) $_SESSION['user_id']) {
    redirect(SITE_URL . '/dat-tour-cua-toi.php');
}

// [Dòng 23 - 25]: Nếu đơn đặt hàng này đã được cấu hình/chọn điểm tập trung trước đó, chuyển hướng trực tiếp đến trang xác nhận đặt tour.
if (!empty($booking['diem_tap_trung_id'])) {
    redirect(SITE_URL . PUBLIC_XAC_NHAN_DAT . '?ma_don=' . rawurlencode($ma_don));
}

// [Dòng 27 - 35]: Truy vấn danh sách tất cả các điểm tập trung/đón khách liên kết với mã Tour hiện tại. Nếu tour không cấu hình điểm tập trung nào, chuyển hướng đi tiếp.
$tour_id = (int) $booking['Tour_ID'];
$pts = $conn->query(
    "SELECT id, ten_diem, dia_chi FROM tbl_tour_pickup_point WHERE tour_id = $tour_id ORDER BY sort_order, id"
)->fetch_all(MYSQLI_ASSOC);

if ($pts === []) {
    redirect(SITE_URL . PUBLIC_XAC_NHAN_DAT . '?ma_don=' . rawurlencode($ma_don));
}

// [Dòng 37 - 53]: Xử lý khi người dùng gửi biểu mẫu POST chọn điểm tập trung: Kiểm tra tính hợp lệ của ID đã chọn, cập nhật cơ sở dữ liệu và chuyển hướng đến trang xác nhận đặt tour.
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pid = (int) ($_POST['diem_tap_trung_id'] ?? 0);
    $ok = false;
    foreach ($pts as $p) {
        if ((int) $p['id'] === $pid) {
            $ok = true;
            break;
        }
    }
    if (!$ok) {
        $error = 'Vui lòng chọn điểm tập trung hợp lệ.';
    } else {
        $bid = (int) $booking['B_ID'];
        $conn->query("UPDATE tbl_booking SET diem_tap_trung_id = $pid WHERE B_ID = $bid AND Cu_ID = " . (int) $_SESSION['user_id']);
        redirect(SITE_URL . PUBLIC_XAC_NHAN_DAT . '?ma_don=' . rawurlencode($ma_don));
    }
}

// [Dòng 55 - 57]: Cấu hình tiêu đề trang và nạp giao diện header của hệ thống.
$pageTitle = 'Chọn điểm tập trung';
require __DIR__ . '/includes/header.php';
?>

<!-- [Dòng 59 - 81]: Giao diện HTML của trang lựa chọn điểm tập trung hiển thị tên tour, mã đơn đặt hàng và danh sách các điểm tập trung dưới dạng nút chọn radio. -->
<div class="container" style="margin: 100px auto; max-width: 640px;">
    <h1 style="font-size: 26px; margin-bottom: 12px;">Chọn điểm tập trung</h1>
    <p style="color: var(--text-muted); margin-bottom: 24px;">Tour: <strong><?= sanitize($booking['ten_tour']) ?></strong> — Mã đơn <strong><?= sanitize($booking['ma_don']) ?></strong></p>

    <?php if ($error !== ''): ?>
        <div style="background:#f8d7da;color:#721c24;padding:12px;border-radius:8px;margin-bottom:16px;"><?= sanitize($error) ?></div>
    <?php endif; ?>

    <form method="post" style="background:var(--white);border:1px solid var(--border);border-radius:var(--radius);padding:24px;">
        <?php foreach ($pts as $p): ?>
            <label style="display:flex;gap:12px;align-items:flex-start;padding:14px;border:1px solid var(--border);border-radius:8px;margin-bottom:12px;cursor:pointer;">
                <input type="radio" name="diem_tap_trung_id" value="<?= (int) $p['id'] ?>" required style="margin-top:4px;">
                <span>
                    <strong><?= sanitize($p['ten_diem']) ?></strong>
                    <?php if (!empty($p['dia_chi'])): ?>
                        <br><span style="font-size:14px;color:var(--text-muted);"><?= nl2br(sanitize($p['dia_chi'])) ?></span>
                    <?php endif; ?>
                </span>
            </label>
        <?php endforeach; ?>
        <button type="submit" class="btn-primary" style="width:100%;padding:14px;margin-top:8px;">Xác nhận</button>
    </form>
</div>

<?php
// [Dòng 83 - 84]: Nạp tệp footer kết thúc và giải phóng đóng kết nối cơ sở dữ liệu.
require __DIR__ . '/includes/footer.php';
$conn->close();
?>

