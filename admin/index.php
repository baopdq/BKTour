<?php
require_once __DIR__ . '/../includes/config.php';

// [Dòng 4 - 6]: Xác thực quyền Admin. Nếu chưa đăng nhập hoặc không phải Admin, chuyển hướng sang trang đăng nhập.
if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/dang-nhap.php?redirect=admin/');
}

// [Dòng 8]: Khởi tạo kết nối tới cơ sở dữ liệu.
$conn = getConnection();

// [Dòng 10 - 15]: Lấy số liệu thống kê chung (Số tour đang hoạt động, số khách hàng, tổng số đơn đặt và doanh thu dự kiến của các đơn chưa hủy).
$stats = [
    'tours'   => (int) $conn->query("SELECT COUNT(*) c FROM tbl_tour WHERE trang_thai = 'active'")->fetch_assoc()['c'],
    'users'   => (int) $conn->query("SELECT COUNT(*) c FROM tbl_customer WHERE role = 'customer'")->fetch_assoc()['c'],
    'orders'  => (int) $conn->query("SELECT COUNT(*) c FROM tbl_booking")->fetch_assoc()['c'],
    'revenue' => (float) $conn->query("SELECT COALESCE(SUM(tong_tien), 0) c FROM tbl_booking WHERE trang_thai_don != 'cancelled'")->fetch_assoc()['c'],
];

// [Dòng 17 - 25]: Thực hiện câu truy vấn lấy 8 đơn đặt hàng mới nhất kết hợp với bảng thông tin tour và khách hàng.
$recent_orders = $conn->query(
    "SELECT b.B_ID, b.ma_don, b.so_nguoi_lon, b.so_tre_em, b.tong_tien, b.trang_thai_don, b.created_at,
            t.ten_tour, c.Cu_Name
     FROM tbl_booking b
     JOIN tbl_tour t ON b.Tour_ID = t.Tour_ID
     JOIN tbl_customer c ON b.Cu_ID = c.Cu_ID
     ORDER BY b.created_at DESC
     LIMIT 8"
);

// [Dòng 27 - 31]: Định nghĩa mảng ánh xạ các lớp giao diện và chuỗi hiển thị tương ứng với từng trạng thái của đơn đặt hàng.
$status_map = [
    'pending'   => ['badge-pending', 'Đang chờ'],
    'confirmed' => ['badge-confirmed', 'Đã xác nhận'],
    'cancelled' => ['badge-inactive', 'Đã hủy'],
];

// [Dòng 33 - 36]: Cấu hình tiêu đề trang, menu quản trị hiện tại và nạp tệp layout bắt đầu layout-start.php.
$pageTitle = 'Dashboard - Admin';
$adminApp = 'main';
$adminNav = 'dashboard';
require __DIR__ . '/includes/layout-start.php';
?>

            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:12px;margin-bottom:28px;">
                <a href="<?= SITE_URL ?>/admin/nha-xe/index.php" class="btn-outline" style="padding:14px 16px;text-align:center;font-weight:600;"><i class="fas fa-bus" style="margin-right:8px;"></i>Khu nhà xe</a>
                <a href="<?= SITE_URL ?>/admin/doi-tac/index.php" class="btn-outline" style="padding:14px 16px;text-align:center;font-weight:600;"><i class="fas fa-handshake" style="margin-right:8px;"></i>Khu đối tác</a>
            </div>

            <div class="stats-cards">
                <div class="stat-card">
                    <div class="stat-icon blue"><i class="fas fa-map-marked-alt"></i></div>
                    <div>
                        <div class="stat-value"><?= number_format($stats['tours']) ?></div>
                        <div class="stat-name">Tour đang hoạt động</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green"><i class="fas fa-users"></i></div>
                    <div>
                        <div class="stat-value"><?= number_format($stats['users']) ?></div>
                        <div class="stat-name">Khách hàng</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon orange"><i class="fas fa-suitcase"></i></div>
                    <div>
                        <div class="stat-value"><?= number_format($stats['orders']) ?></div>
                        <div class="stat-name">Tổng đơn đặt tour</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon purple"><i class="fas fa-money-bill-wave"></i></div>
                    <div>
                        <div class="stat-value"><?= $stats['revenue'] >= 1_000_000 ? number_format($stats['revenue'] / 1_000_000, 1) . 'M' : number_format($stats['revenue'], 0, ',', '.') ?></div>
                        <div class="stat-name">Giá trị đơn (chưa hủy)</div>
                    </div>
                </div>
            </div>

            <div class="data-table">
                <div class="table-header">
                    <span class="table-title"><i class="fas fa-list" style="color:var(--accent);margin-right:8px"></i>Đơn đặt tour gần đây</span>
                    <a href="<?= SITE_URL ?>/admin/bookings.php" class="btn-outline" style="font-size:13px;padding:7px 16px">Xem tất cả</a>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Mã đơn</th>
                            <th>Tên khách</th>
                            <th>Tour</th>
                            <th>Số khách</th>
                            <th>Tổng tiền</th>
                            <th>Trạng thái</th>
                            <th>Ngày đặt</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($recent_orders && $recent_orders->num_rows > 0): ?>
                            <?php while ($order = $recent_orders->fetch_assoc()): ?>
                                <?php
                                $st = $status_map[$order['trang_thai_don']] ?? ['badge-pending', $order['trang_thai_don']];
                                ?>
                                <tr>
                                    <td><strong style="color:var(--primary)"><?= sanitize($order['ma_don']) ?></strong></td>
                                    <td><?= sanitize($order['Cu_Name']) ?></td>
                                    <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= sanitize($order['ten_tour']) ?></td>
                                    <td><?= (int) $order['so_nguoi_lon'] ?> NL<?= (int) $order['so_tre_em'] ? ' + ' . (int) $order['so_tre_em'] . ' TE' : '' ?></td>
                                    <td><strong><?= formatPrice($order['tong_tien']) ?></strong></td>
                                    <td><span class="badge <?= $st[0] ?>"><?= $st[1] ?></span></td>
                                    <td style="color:var(--text-muted);font-size:13px"><?= date('d/m/Y', strtotime($order['created_at'])) ?></td>
                                    <td>
                                        <a href="<?= SITE_URL ?>/admin/booking-detail.php?id=<?= (int) $order['B_ID'] ?>" style="color:var(--primary);font-size:13px" title="Chi tiết">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align:center;color:var(--text-muted);padding:24px">Chưa có đơn đặt tour.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

<?php require __DIR__ . '/includes/layout-end.php'; ?>
