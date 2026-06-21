<?php
// [Dòng 2 - 2]: Nạp cấu hình hệ thống
require_once __DIR__ . '/../../includes/config.php';

// [Dòng 4 - 6]: Kiểm tra xem người dùng có vai trò nhà xe hay không
if (!is_nha_xe_portal_user()) {
    redirect_to_role_home();
}

// [Dòng 8 - 9]: Khởi tạo kết nối cơ sở dữ liệu và tự động chạy chức năng chốt lịch xe nếu quá hạn
$conn = getConnection();
departure_schedule_apply_auto_chot($conn);

// [Dòng 11 - 20]: Lấy mã liên kết nhà xe và thông báo lỗi nếu tài khoản chưa được gán
$nha_id = linked_nha_xe_id();
if ($nha_id <= 0) {
    $pageTitle = 'Lịch chạy xe';
    $portalKind = 'nha_xe';
    $portalNav = 'lich';
    require __DIR__ . '/../../includes/portal-layout-start.php';
    echo '<div class="admin-container"><p style="background:#fff3cd;padding:16px;border-radius:8px;">Tài khoản chưa được gán nhà xe.</p></div>';
    require __DIR__ . '/../../includes/portal-layout-end.php';
    exit;
}

// [Dòng 22 - 35]: Truy vấn danh sách các lịch trình chạy xe đã gán cho nhà xe này (bao gồm thông tin tour, biển số xe, khách đặt)
$rows = $conn->query(
    "SELECT lk.id, lk.tour_id, lk.ngay_khai_hanh, lk.so_cho_con, lk.da_chot, lk.ngay_chot, lk.gio_xuat_phat,
        t.ten_tour,
        x.bien_so, nx.ten_nha_xe,
        (SELECT COALESCE(SUM(b.so_nguoi_lon + b.so_tre_em), 0) FROM tbl_booking b
            WHERE b.schedule_id = lk.id AND b.trang_thai_don <> 'cancelled') AS da_dat
     FROM tbl_departure_schedule lk
     INNER JOIN tbl_tour t ON lk.tour_id = t.Tour_ID
     INNER JOIN tbl_vehicle x ON lk.xe_id = x.id
     INNER JOIN tbl_transport_provider nx ON x.nha_xe_id = nx.id
     WHERE nx.id = $nha_id
     ORDER BY lk.ngay_khai_hanh DESC, lk.id DESC
     LIMIT 200"
)->fetch_all(MYSQLI_ASSOC);

// [Dòng 37 - 40]: Cấu hình các tham số bố cục giao diện cho trang lịch chạy xe và nạp phần mở đầu layout
$pageTitle = 'Lịch chạy xe';
$portalKind = 'nha_xe';
$portalNav = 'lich';
require __DIR__ . '/../../includes/portal-layout-start.php';
?>

            <?php // [Dòng 43 - 49]: Định nghĩa CSS nội bộ định dạng bảng dữ liệu lịch chạy xe ?>
            <style>
                .admin-container { max-width: 1100px; margin: 0 auto; }
                .card { background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 24px; }
                table { width: 100%; border-collapse: collapse; font-size: 14px; }
                th, td { padding: 10px; text-align: left; border-bottom: 1px solid var(--border); vertical-align: top; }
                th { background: var(--bg); }
            </style>

            <?php // [Dòng 51 - 58]: Hiển thị đường dẫn quay lại, tiêu đề và mô tả của trang lịch trình chạy xe ?>
            <div class="admin-container">
                <div style="margin-bottom: 16px;">
                    <a href="<?= SITE_URL ?>/portal/nha-xe/index.php" style="color: var(--primary); font-size: 14px; text-decoration: none;">← Trang chủ nhà xe</a>
                </div>
                <h1 style="margin: 0 0 8px;">Lịch trình chạy xe</h1>
                <p style="color: var(--text-muted); margin-bottom: 20px; line-height: 1.6; max-width: 720px;">
                    Chỉ hiển thị lịch đã gán xe thuộc đơn vị của bạn. Trạng thái chốt do hệ thống hoặc quản trị tour quyết định; bạn xem để chủ động điều phối xe.
                </p>

                <?php // [Dòng 60 - 101]: Thẻ chứa bảng danh sách chi tiết các chuyến chạy xe (ngày chạy, tên tour, biển số xe, số khách, chỗ trống, trạng thái chốt) ?>
                <div class="card">
                    <?php if (count($rows) === 0): ?>
                        <p style="color: var(--text-muted); margin: 0;">Chưa có lịch nào gán xe cho đơn vị của bạn.</p>
                    <?php else: ?>
                        <div style="overflow-x: auto;">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Ngày chạy</th>
                                        <th>Tour</th>
                                        <th>Xe</th>
                                        <th>Khách đặt</th>
                                        <th>Chỗ trống</th>
                                        <th>Trạng thái</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rows as $r): ?>
                                        <tr>
                                            <td><strong><?= date('d/m/Y', strtotime($r['ngay_khai_hanh'])) ?></strong><?= $r['gio_xuat_phat'] ? '<br><small style="color:var(--text-muted);">' . sanitize($r['gio_xuat_phat']) . '</small>' : '' ?></td>
                                            <td><?= sanitize($r['ten_tour']) ?></td>
                                            <td><?= sanitize(trim(($r['bien_so'] ?? ''))) ?: '—' ?></td>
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
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

<?php 
// [Dòng 103 - 103]: Nạp phần kết thúc giao diện trang quản trị cổng thông tin
require __DIR__ . '/../../includes/portal-layout-end.php';
