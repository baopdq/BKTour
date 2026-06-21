<?php
require_once __DIR__ . '/../../includes/config.php';

// [Dòng 4 - 6]: Kiểm tra trạng thái đăng nhập và quyền Admin. Nếu không có quyền Admin, chuyển hướng sang trang đăng nhập.
if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/dang-nhap.php?redirect=' . rawurlencode('admin/nha-xe/lich-chay-xe.php'));
}

// [Dòng 8 - 9]: Kết nối CSDL và gọi hàm tự động chốt đặt chỗ đối với các lịch chạy xe đã tới hạn khởi hành.
$conn = getConnection();
departure_schedule_apply_auto_chot($conn);

// [Dòng 11 - 18]: Xử lý chốt đặt chỗ thủ công của lịch chạy xe thông qua GET 'action=chot'.
if (isset($_GET['action']) && $_GET['action'] === 'chot' && isset($_GET['sid'])) {
    $sid = (int) $_GET['sid'];
    if ($sid > 0) {
        $conn->query("UPDATE tbl_departure_schedule SET da_chot = 1, ngay_chot = NOW() WHERE id = $sid AND xe_id IS NOT NULL AND da_chot = 0");
    }
    header('Location: lich-chay-xe.php');
    exit();
}

// [Dòng 20 - 33]: Thực hiện truy vấn lấy danh sách tối đa 200 lịch trình xe đã gán (xe_id IS NOT NULL), kết hợp lấy thông tin xe, nhà xe và đếm tổng số lượng khách hàng thực tế đã đặt chỗ của lịch đó.
$rows = $conn->query(
    "SELECT lk.id, lk.tour_id, lk.ngay_khai_hanh, lk.so_cho_con, lk.da_chot, lk.ngay_chot, lk.gio_xuat_phat,
        t.ten_tour,
        x.bien_so, nx.ten_nha_xe,
        (SELECT COALESCE(SUM(b.so_nguoi_lon + b.so_tre_em), 0) FROM tbl_booking b
            WHERE b.schedule_id = lk.id AND b.trang_thai_don <> 'cancelled') AS da_dat
     FROM tbl_departure_schedule lk
     INNER JOIN tbl_tour t ON lk.tour_id = t.Tour_ID
     LEFT JOIN tbl_vehicle x ON lk.xe_id = x.id
     LEFT JOIN tbl_transport_provider nx ON x.nha_xe_id = nx.id
     WHERE lk.xe_id IS NOT NULL
     ORDER BY lk.ngay_khai_hanh DESC, lk.id DESC
     LIMIT 200"
)->fetch_all(MYSQLI_ASSOC);

// [Dòng 35 - 38]: Định nghĩa tiêu đề trang quản trị, menu điều hướng đang mở và nạp tệp layout bắt đầu layout-start.php.
$pageTitle = 'Lịch chạy xe';
$adminApp = 'transport';
$adminNav = 'lich-chay';
require __DIR__ . '/../includes/layout-start.php';
?>

            <style>
                .admin-container { max-width: 1100px; margin: 0 auto; }
                .card { background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 24px; }
                table { width: 100%; border-collapse: collapse; font-size: 14px; }
                th, td { padding: 10px; text-align: left; border-bottom: 1px solid var(--border); vertical-align: top; }
                th { background: var(--bg); }
            </style>

            <div class="admin-container">
                <div style="margin-bottom: 16px;">
                    <a href="<?= SITE_URL ?>/admin/nha-xe/index.php" style="color: var(--primary); font-size: 14px; text-decoration: none;">← Trang chủ nhà xe</a>
                </div>
                <h1 style="margin: 0 0 8px;">Lịch trình chạy xe</h1>
                <p style="color: var(--text-muted); margin-bottom: 20px; line-height: 1.6; max-width: 720px;">
                    Các lịch đã gán xe. Số khách = đơn không hủy. Hệ thống <strong>tự chốt</strong> khi hết chỗ trống hoặc đến ngày chạy; có thể <strong>chốt tay</strong> trước khi đủ khách nếu cần.
                </p>

                <div class="card">
                    <?php if (count($rows) === 0): ?>
                        <p style="color: var(--text-muted); margin: 0;">Chưa có lịch nào gán xe. Gán xe trong Admin → Tour → «Lịch &amp; xe».</p>
                    <?php else: ?>
                        <div style="overflow-x: auto;">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Ngày chạy</th>
                                        <th>Tour</th>
                                        <th>Xe / nhà xe</th>
                                        <th>Khách đặt</th>
                                        <th>Chỗ trống</th>
                                        <th>Trạng thái</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rows as $r): ?>
                                        <tr>
                                            <td><strong><?= date('d/m/Y', strtotime($r['ngay_khai_hanh'])) ?></strong><?= $r['gio_xuat_phat'] ? '<br><small style="color:var(--text-muted);">' . sanitize($r['gio_xuat_phat']) . '</small>' : '' ?></td>
                                            <td><?= sanitize($r['ten_tour']) ?></td>
                                            <td><?= sanitize(trim(($r['ten_nha_xe'] ?? '') . ($r['bien_so'] ? ' · ' . $r['bien_so'] : ''))) ?: '—' ?></td>
                                            <td><?= (int) $r['da_dat'] ?></td>
                                            <td><?= (int) $r['so_cho_con'] ?></td>
                                            <td>
                                                <?php if ((int) $r['da_chot'] !== 0): ?>
                                                    <span style="background:#e8f4ec;color:#1e8449;padding:4px 10px;border-radius:20px;font-size:12px;font-weight:600;">Đã chốt</span>
                                                    <?php if (!empty($r['ngay_chot'])): ?>
                                                        <br><small style="color:var(--text-muted);"><?= date('d/m/Y H:i', strtotime($r['ngay_chot'])) ?></small>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span style="background:#fff3cd;color:#856404;padding:4px 10px;border-radius:20px;font-size:12px;">Mở đặt</span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="white-space: nowrap;">
                                                <a href="<?= SITE_URL ?>/admin/tour-schedules.php?id=<?= (int) $r['tour_id'] ?>" style="color: var(--primary); font-size: 13px;">Lịch tour</a>
                                                <?php if ((int) $r['da_chot'] === 0): ?>
                                                    <a href="?action=chot&amp;sid=<?= (int) $r['id'] ?>" onclick="return confirm('Chốt lịch này?');" style="color: var(--accent-dark); margin-left: 10px; font-size: 13px;">Chốt</a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

<?php require __DIR__ . '/../includes/layout-end.php'; ?>
