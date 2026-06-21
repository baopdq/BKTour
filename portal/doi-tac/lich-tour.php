<?php
// [Dòng 2 - 2]: Nạp cấu hình hệ thống
require_once __DIR__ . '/../../includes/config.php';

// [Dòng 4 - 6]: Kiểm tra xem người dùng có vai trò đối tác hay không
if (!is_doi_tac_portal_user()) {
    redirect_to_role_home();
}

// [Dòng 8 - 9]: Khởi tạo kết nối cơ sở dữ liệu và tự động chạy chức năng chốt lịch xe nếu quá hạn
$conn = getConnection();
departure_schedule_apply_auto_chot($conn);

// [Dòng 11 - 20]: Lấy mã liên kết địa điểm đối tác và thông báo lỗi nếu tài khoản chưa được gán
$dt_id = linked_doi_tac_diem_id();
if ($dt_id <= 0) {
    $pageTitle = 'Tour & đón khách';
    $portalKind = 'doi_tac';
    $portalNav = 'lich';
    require __DIR__ . '/../../includes/portal-layout-start.php';
    echo '<div class="admin-container"><p style="background:#fff3cd;padding:16px;border-radius:8px;">Tài khoản chưa được gán đối tác địa điểm.</p></div>';
    require __DIR__ . '/../../includes/portal-layout-end.php';
    exit;
}

// [Dòng 22 - 22]: Xác định chế độ xem lịch trình ('sap_toi' hoặc 'tat_ca') dựa trên tham số GET
$view = isset($_GET['view']) && $_GET['view'] === 'tat_ca' ? 'tat_ca' : 'sap_toi';

// [Dòng 24 - 59]: Truy vấn danh sách các lịch trình xe tương ứng với chế độ xem lọc theo mã đối tác địa điểm
if ($view === 'sap_toi') {
    $rows = $conn->query(
        "SELECT lk.id, lk.tour_id, lk.ngay_khai_hanh, lk.so_cho_con, lk.da_chot, lk.ngay_chot, lk.gio_xuat_phat, lk.diem_don_chinh,
            lk.huong_dan_name, lk.huong_dan_phone,
            t.ten_tour,
            x.bien_so, x.so_ghe AS xe_so_ghe, nx.ten_nha_xe, nx.dien_thoai AS nha_xe_phone,
            (SELECT COALESCE(SUM(b.so_nguoi_lon + b.so_tre_em), 0) FROM tbl_booking b
                 WHERE b.schedule_id = lk.id AND b.trang_thai_don <> 'cancelled') AS da_dat
         FROM tbl_departure_schedule lk
         INNER JOIN tbl_tour t ON lk.tour_id = t.Tour_ID
         LEFT JOIN tbl_vehicle x ON lk.xe_id = x.id
         LEFT JOIN tbl_transport_provider nx ON x.nha_xe_id = nx.id
         WHERE lk.doi_tac_diem_id = $dt_id
           AND lk.ngay_khai_hanh >= CURDATE()
         ORDER BY lk.ngay_khai_hanh ASC,
                  COALESCE(NULLIF(TRIM(lk.gio_xuat_phat), ''), '00:00') ASC,
                  lk.id ASC
         LIMIT 200"
    )->fetch_all(MYSQLI_ASSOC);
} else {
    $rows = $conn->query(
        "SELECT lk.id, lk.tour_id, lk.ngay_khai_hanh, lk.so_cho_con, lk.da_chot, lk.ngay_chot, lk.gio_xuat_phat, lk.diem_don_chinh,
            lk.huong_dan_name, lk.huong_dan_phone,
            t.ten_tour,
            x.bien_so, x.so_ghe AS xe_so_ghe, nx.ten_nha_xe, nx.dien_thoai AS nha_xe_phone,
            (SELECT COALESCE(SUM(b.so_nguoi_lon + b.so_tre_em), 0) FROM tbl_booking b
                 WHERE b.schedule_id = lk.id AND b.trang_thai_don <> 'cancelled') AS da_dat
         FROM tbl_departure_schedule lk
         INNER JOIN tbl_tour t ON lk.tour_id = t.Tour_ID
         LEFT JOIN tbl_vehicle x ON lk.xe_id = x.id
         LEFT JOIN tbl_transport_provider nx ON x.nha_xe_id = nx.id
         WHERE lk.doi_tac_diem_id = $dt_id
         ORDER BY lk.ngay_khai_hanh DESC, lk.id DESC
         LIMIT 200"
    )->fetch_all(MYSQLI_ASSOC);
}

// [Dòng 61 - 64]: Khai báo tiêu đề, cấu hình bố cục và nạp phần bắt đầu giao diện cổng thông tin
$pageTitle = 'Tour & đón khách';
$portalKind = 'doi_tac';
$portalNav = 'lich';
require __DIR__ . '/../../includes/portal-layout-start.php';
?>

            <?php // [Dòng 67 - 82]: Định nghĩa CSS nội bộ định dạng bảng dữ liệu và thẻ chọn chế độ xem ?>
            <style>
                .admin-container { max-width: 1100px; margin: 0 auto; }
                .card { background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 24px; }
                table { width: 100%; border-collapse: collapse; font-size: 14px; }
                th, td { padding: 10px; text-align: left; border-bottom: 1px solid var(--border); vertical-align: top; }
                th { background: var(--bg); }
                .tabs { display: flex; gap: 8px; margin-bottom: 18px; flex-wrap: wrap; }
                .tabs a {
                    padding: 10px 16px; border-radius: 10px; text-decoration: none; font-weight: 600; font-size: 14px;
                    border: 1px solid var(--border); color: var(--text);
                }
                .tabs a:hover { border-color: var(--primary); color: var(--primary); }
                .tabs a.active { background: var(--primary); color: #fff; border-color: var(--primary); }
                .muted { color: var(--text-muted); font-size: 13px; }
                .pickup-hint { font-size: 12px; color: var(--accent-dark); font-weight: 600; margin-top: 4px; }
            </style>

            <?php // [Dòng 84 - 97]: Hiển thị đường dẫn quay lại, tiêu đề, mô tả và thanh tab chuyển chế độ xem lịch trình ?>
            <div class="admin-container">
                <div style="margin-bottom: 16px;">
                    <a href="<?= SITE_URL ?>/portal/doi-tac/index.php" style="color: var(--primary); font-size: 14px; text-decoration: none;">← Hồ sơ đơn vị</a>
                </div>
                <h1 style="margin: 0 0 8px;">Tour &amp; phối hợp đón khách</h1>
                <p style="color: var(--text-muted); margin-bottom: 16px; line-height: 1.6;">
                    Danh sách lịch tour đã gán đơn vị của bạn, kèm <strong>nhà xe / xe</strong> được phân cho từng ngày và <strong>số khách đã đặt</strong>.
                    Chế độ «Sắp tới» xếp theo <strong>ngày tăng dần</strong> rồi <strong>giờ xuất phát</strong> để bạn sắp thời gian đón / phục vụ tại điểm cho phù hợp.
                </p>

                <div class="tabs">
                    <a href="lich-tour.php?view=sap_toi" class="<?= $view === 'sap_toi' ? 'active' : '' ?>">Sắp tới (theo ngày &amp; giờ)</a>
                    <a href="lich-tour.php?view=tat_ca" class="<?= $view === 'tat_ca' ? 'active' : '' ?>">Tất cả / lịch sử</a>
                </div>

                <?php // [Dòng 99 - 174]: Hiển thị danh sách lịch trình hoạt động của đối tác dưới dạng bảng gồm ngày giờ, tour, điểm đón, nhà xe & xe, số lượng khách ?>
                <div class="card">
                    <?php if (count($rows) === 0): ?>
                        <p style="color: var(--text-muted); margin: 0;">
                            <?= $view === 'sap_toi' ? 'Không có lịch nào từ hôm nay trở đi. Thử xem «Tất cả / lịch sử».' : 'Chưa có lịch nào gắn đơn vị của bạn.' ?>
                        </p>
                    <?php else: ?>
                        <div style="overflow-x: auto;">
                            <table>
                                <thead>
                                    <tr>
                                        <th style="width:44px;">#</th>
                                        <th>Ngày &amp; giờ</th>
                                        <th>Tour</th>
                                        <th>Điểm đón / ghi chú</th>
                                        <th>Nhà xe &amp; xe</th>
                                        <th>Khách đặt</th>
                                        <th>Chỗ trống</th>
                                        <th>Trạng thái</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rows as $i => $r): ?>
                                        <tr>
                                            <td class="muted"><?= $i + 1 ?></td>
                                            <td>
                                                <strong><?= date('d/m/Y', strtotime($r['ngay_khai_hanh'])) ?></strong>
                                                <?php if (!empty(trim((string) ($r['gio_xuat_phat'] ?? '')))): ?>
                                                    <br><span style="font-weight:600;color:var(--primary);"><?= sanitize($r['gio_xuat_phat']) ?></span>
                                                <?php else: ?>
                                                    <br><span class="muted">Giờ xe: —</span>
                                                <?php endif; ?>
                                                <?php if ($view === 'sap_toi' && (int) $r['da_dat'] > 0): ?>
                                                    <div class="pickup-hint">Ưu tiên phối hợp đón theo giờ xe &amp; điểm đón.</div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a href="<?= SITE_URL ?>/chi-tiet-tour.php?id=<?= (int) $r['tour_id'] ?>" target="_blank" rel="noopener" style="color:var(--primary);font-weight:600;"><?= sanitize($r['ten_tour']) ?></a>
                                                <?php if (!empty($r['huong_dan_name']) || !empty($r['huong_dan_phone'])): ?>
                                                    <br><small class="muted">HDV: <?= sanitize(trim(($r['huong_dan_name'] ?? '') . ($r['huong_dan_phone'] ? ' · ' . $r['huong_dan_phone'] : ''))) ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if (!empty($r['diem_don_chinh'])): ?>
                                                    <?= nl2br(sanitize($r['diem_don_chinh'])) ?>
                                                <?php else: ?>
                                                    <span class="muted">—</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if (!empty($r['bien_so'])): ?>
                                                    <strong><?= sanitize($r['ten_nha_xe'] ?? '') ?></strong>
                                                    <br><span class="muted"><?= sanitize($r['bien_so']) ?> · <?= (int) ($r['xe_so_ghe'] ?? 0) ?> chỗ</span>
                                                    <?php if (!empty($r['nha_xe_phone'])): ?>
                                                        <br><small class="muted">☎ <?= sanitize($r['nha_xe_phone']) ?></small>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="muted">Chưa gán xe</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><strong><?= (int) $r['da_dat'] ?></strong></td>
                                            <td><?= (int) $r['so_cho_con'] ?></td>
                                            <td>
                                                <?php if ((int) $r['da_chot'] !== 0): ?>
                                                    <span style="background:#e8f4ec;color:#1e8449;padding:4px 10px;border-radius:20px;font-size:12px;font-weight:600;">Đã chốt</span>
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
// [Dòng 176 - 176]: Nạp phần kết thúc giao diện trang quản trị cổng thông tin
require __DIR__ . '/../../includes/portal-layout-end.php';
