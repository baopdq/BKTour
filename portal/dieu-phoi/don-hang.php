<?php
// [Dòng 2 - 2]: Nạp tệp cấu hình hệ thống để sử dụng các hàm và cấu hình chung
require_once __DIR__ . '/../../includes/config.php';

// [Dòng 4 - 7]: Kiểm tra quyền đăng nhập và vai trò người dùng, yêu cầu vai trò điều phối (dieu_phoi)
if (!isLoggedIn() || current_user_role() !== 'dieu_phoi') {
    redirect_to_role_home();
}

// [Dòng 8 - 11]: Lấy kết nối cơ sở dữ liệu và thiết lập các thông tin cơ bản cho trang web
$conn = getConnection();
$pageTitle = 'Quản lý đơn';
$portalKind = 'dieu_phoi';
$portalNav = 'donhang';

// [Dòng 13 - 19]: Xác định danh sách trạng thái hợp lệ và thiết lập điều kiện WHERE cho truy vấn dựa trên bộ lọc trạng thái đơn
$allowed = ['pending', 'confirmed', 'cancelled', 'completed'];
$filter = isset($_GET['status']) && in_array($_GET['status'], $allowed, true) ? $_GET['status'] : '';
$where = "WHERE b.trang_thai_don <> ''";
if ($filter !== '') {
    $fe = $conn->real_escape_string($filter);
    $where .= " AND b.trang_thai_don = '$fe'";
}

// [Dòng 21 - 31]: Truy vấn cơ sở dữ liệu để lấy danh sách tối đa 80 đơn đặt tour mới nhất cùng thông tin khách hàng, tour và lịch khởi hành
$bookings = $conn->query(
    "SELECT b.B_ID, b.ma_don, b.trang_thai_don, b.trang_thai_tt, b.tong_tien, b.tien_coc, b.created_at,
            t.ten_tour, c.Cu_Name, c.Cu_Phone, lk.ngay_khai_hanh
     FROM tbl_booking b
     JOIN tbl_tour t ON b.Tour_ID = t.Tour_ID
     JOIN tbl_customer c ON b.Cu_ID = c.Cu_ID
     LEFT JOIN tbl_departure_schedule lk ON b.schedule_id = lk.id
     $where
     ORDER BY b.created_at DESC
     LIMIT 80"
)->fetch_all(MYSQLI_ASSOC);

// [Dòng 33 - 38]: Định nghĩa mảng nhãn trạng thái đơn hàng từ tiếng Anh sang tiếng Việt để hiển thị trên giao diện
$labels = [
    'pending' => 'Đang chờ',
    'confirmed' => 'Đã xác nhận',
    'cancelled' => 'Đã hủy',
    'completed' => 'Hoàn thành',
];

// [Dòng 40 - 40]: Nạp phần mở đầu giao diện trang quản trị cổng thông tin
require __DIR__ . '/../../includes/portal-layout-start.php';
?>

<?php // [Dòng 43 - 80]: Hiển thị giao diện chính của trang quản lý đơn bao gồm các nút lọc trạng thái và bảng danh sách đơn đặt tour ?>
<div class="admin-container" style="max-width:1100px;margin:0 auto;">
    <h1 style="margin-bottom:8px;">Quản lý đơn đặt tour</h1>
    <p style="color:var(--text-muted);margin-bottom:20px;">Theo dõi và mở chi tiết đơn (xử lý trạng thái tại admin nếu có quyền).</p>

    <div style="margin-bottom:16px;display:flex;flex-wrap:wrap;gap:8px;">
        <a href="don-hang.php" class="<?= $filter === '' ? 'btn-primary' : 'btn-outline' ?>" style="padding:8px 14px;">Tất cả</a>
        <?php foreach ($labels as $code => $label): ?>
            <a href="?status=<?= rawurlencode($code) ?>" class="<?= $filter === $code ? 'btn-primary' : 'btn-outline' ?>" style="padding:8px 14px;"><?= sanitize($label) ?></a>
        <?php endforeach; ?>
    </div>

    <div style="overflow-x:auto;background:var(--white);border:1px solid var(--border);border-radius:var(--radius);">
        <table style="width:100%;border-collapse:collapse;font-size:14px;">
            <tr style="background:var(--bg);text-align:left;">
                <th style="padding:10px;">Mã đơn</th>
                <th style="padding:10px;">Khách</th>
                <th style="padding:10px;">Tour</th>
                <th style="padding:10px;">Ngày chạy</th>
                <th style="padding:10px;">TT đơn</th>
                <th style="padding:10px;">TT thanh toán</th>
                <th style="padding:10px;text-align:right;">Tiền</th>
            </tr>
            <?php foreach ($bookings as $b): ?>
                <tr style="border-top:1px solid var(--border);">
                    <td style="padding:10px;">
                        <a href="<?= SITE_URL ?>/admin/booking-detail.php?id=<?= (int) $b['B_ID'] ?>" style="color:var(--primary);font-weight:600;"><?= sanitize($b['ma_don']) ?></a>
                    </td>
                    <td style="padding:10px;"><?= sanitize($b['Cu_Name']) ?><br><small><?= sanitize($b['Cu_Phone']) ?></small></td>
                    <td style="padding:10px;"><?= sanitize($b['ten_tour']) ?></td>
                    <td style="padding:10px;"><?= !empty($b['ngay_khai_hanh']) ? date('d/m/Y', strtotime($b['ngay_khai_hanh'])) : '—' ?></td>
                    <td style="padding:10px;"><?= sanitize($labels[$b['trang_thai_don']] ?? $b['trang_thai_don']) ?></td>
                    <td style="padding:10px;"><?= sanitize($b['trang_thai_tt']) ?></td>
                    <td style="padding:10px;text-align:right;"><?= formatPrice($b['tong_tien']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>

<?php 
// [Dòng 82 - 82]: Nạp phần kết thúc giao diện trang quản trị cổng thông tin
require __DIR__ . '/../../includes/portal-layout-end.php';
