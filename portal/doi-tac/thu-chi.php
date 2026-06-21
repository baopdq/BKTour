<?php
// [Dòng 2 - 2]: Nạp cấu hình hệ thống
require_once __DIR__ . '/../../includes/config.php';

// [Dòng 4 - 6]: Kiểm tra quyền truy cập của người dùng với vai trò đối tác
if (!is_doi_tac_portal_user()) {
    redirect_to_role_home();
}

// [Dòng 8 - 13]: Khởi tạo kết nối cơ sở dữ liệu, lấy mã đối tác, khai báo thông số giao diện và nạp bố cục
$conn = getConnection();
$dt_id = linked_doi_tac_diem_id();
$pageTitle = 'Đối soát dự kiến';
$portalKind = 'doi_tac';
$portalNav = 'taichinh';
require __DIR__ . '/../../includes/portal-layout-start.php';

// [Dòng 15 - 19]: Kiểm tra nếu tài khoản chưa được gán đối tác cụ thể thì dừng tiến trình và hiển thị thông báo lỗi
if ($dt_id <= 0) {
    echo '<div class="admin-container"><p style="background:#fff3cd;padding:16px;border-radius:8px;">Tài khoản chưa được gán đối tác.</p></div>';
    require __DIR__ . '/../../includes/portal-layout-end.php';
    exit;
}

// [Dòng 21 - 29]: Truy vấn cơ sở dữ liệu lấy danh sách phân bổ doanh thu dự kiến của đối tác từ các đơn đặt tour thành công
$rows = $conn->query(
    "SELECT brs.so_tien, brs.created_at, b.ma_don, b.tong_tien, t.ten_tour, lk.ngay_khai_hanh
     FROM tbl_booking_revenue_split brs
     INNER JOIN tbl_booking b ON brs.booking_id = b.B_ID
     INNER JOIN tbl_tour t ON b.Tour_ID = t.Tour_ID
     INNER JOIN tbl_departure_schedule lk ON b.schedule_id = lk.id
     WHERE brs.part_key = 'doi_tac' AND lk.doi_tac_diem_id = $dt_id
     ORDER BY brs.id DESC LIMIT 100"
)->fetch_all(MYSQLI_ASSOC);
?>

<?php // [Dòng 32 - 55]: Giao diện người dùng hiển thị bảng danh sách đối soát tài chính dự kiến của đối tác ?>
<div class="admin-container" style="max-width:900px;margin:0 auto;">
    <h1 style="margin-bottom:8px;">Đối soát dự kiến (phần đối tác)</h1>
    <p style="color:var(--text-muted);margin-bottom:20px;">Số tiền được phân bổ khi admin đánh dấu đơn «completed» (tham khảo, không thay thế kế toán).</p>
    <?php if ($rows === []): ?>
        <p style="color:var(--text-muted);">Chưa có bản ghi chia doanh thu cho đơn vị của bạn.</p>
    <?php else: ?>
        <table style="width:100%;border-collapse:collapse;font-size:14px;background:var(--white);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;">
            <tr style="background:var(--bg);text-align:left;">
                <th style="padding:10px;">Mã đơn</th>
                <th style="padding:10px;">Tour</th>
                <th style="padding:10px;">Ngày chạy</th>
                <th style="padding:10px;text-align:right;">Phần đối tác</th>
            </tr>
            <?php foreach ($rows as $r): ?>
                <tr style="border-bottom:1px solid var(--border);">
                    <td style="padding:10px;"><?= sanitize($r['ma_don']) ?></td>
                    <td style="padding:10px;"><?= sanitize($r['ten_tour']) ?></td>
                    <td style="padding:10px;"><?= !empty($r['ngay_khai_hanh']) ? date('d/m/Y', strtotime($r['ngay_khai_hanh'])) : '—' ?></td>
                    <td style="padding:10px;text-align:right;font-weight:600;"><?= formatPrice($r['so_tien']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>

<?php 
// [Dòng 57 - 57]: Nạp phần kết thúc giao diện trang quản trị cổng thông tin
require __DIR__ . '/../../includes/portal-layout-end.php';
