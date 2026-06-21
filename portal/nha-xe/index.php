<?php
// [Dòng 2 - 3]: Nạp các tệp cấu hình hệ thống và thư viện hàm quản lý bảng điều khiển nhà xe
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/portal_dashboard.php';

// [Dòng 5 - 7]: Kiểm tra xem người dùng có vai trò nhà xe hay không
if (!is_nha_xe_portal_user()) {
    redirect_to_role_home();
}

// [Dòng 9 - 18]: Kết nối cơ sở dữ liệu, lấy thông tin nhà xe, truy vấn thống kê xe, doanh thu và danh sách chuyến đi sắp tới
$conn = getConnection();
$nha_id = linked_nha_xe_id();
$ten_nha = '';
if ($nha_id > 0) {
    $row = $conn->query("SELECT ten_nha_xe FROM tbl_transport_provider WHERE id = $nha_id AND trang_thai = 'active'")->fetch_assoc();
    $ten_nha = $row['ten_nha_xe'] ?? '';
}
$stats = portal_stats_nha_xe($conn, $nha_id);
$revenue = portal_revenue_nha_xe($conn, $nha_id);
$lichConfirmed = $nha_id > 0 ? portal_schedules_confirmed_upcoming($conn, $nha_id, 12) : [];

// [Dòng 20 - 23]: Cấu hình các tham số bố cục giao diện cho trang chủ nhà xe và nạp phần mở đầu layout
$pageTitle = 'Khu nhà xe';
$portalKind = 'nha_xe';
$portalNav = 'home';
require __DIR__ . '/../../includes/portal-layout-start.php';
?>

            <?php // [Dòng 26 - 85]: Giao diện chính hiển thị thống kê vận hành nhà xe, doanh thu dự kiến và lối tắt quản lý đội xe / lịch chạy ?>
            <div class="admin-container" style="max-width: 960px; margin: 0 auto;">
                <h1 style="margin-bottom: 8px;">Quản lý nhà xe</h1>
                <?php if ($nha_id <= 0 || $ten_nha === ''): ?>
                    <div style="background:#fff3cd;border:1px solid #ffc107;color:#856404;padding:16px;border-radius:var(--radius);margin-bottom:24px;font-size:14px;">
                        Tài khoản <strong>nhà xe</strong> chưa được gán đơn vị vận chuyển. Liên hệ quản trị viên để được liên kết.
                    </div>
                <?php else: ?>
                    <p class="portal-page-intro">
                        Đơn vị: <strong><?= sanitize($ten_nha) ?></strong> — quản lý xe và theo dõi lịch chạy được phân công.
                    </p>
                    <div class="portal-stat-grid">
                        <div class="portal-stat-box">
                            <div class="label">Xe hoạt động</div>
                            <div class="value"><?= $stats['xe'] ?></div>
                        </div>
                        <div class="portal-stat-box">
                            <div class="label">Lịch sắp chạy</div>
                            <div class="value"><?= $stats['lich_sap'] ?></div>
                        </div>
                        <div class="portal-stat-box">
                            <div class="label">Doanh thu đã chia</div>
                            <div class="value" style="font-size:18px;"><?= formatPrice($revenue['da_chia']) ?></div>
                        </div>
                        <div class="portal-stat-box">
                            <div class="label">Dự kiến (đơn XN)</div>
                            <div class="value" style="font-size:18px;"><?= formatPrice($revenue['du_kien']) ?></div>
                        </div>
                    </div>

                    <div class="portal-revenue-panel">
                        <h2><i class="fas fa-coins"></i> Doanh thu nhà xe</h2>
                        <p class="hint">
                            <strong>Đã chia</strong> — phần nhà xe từ đơn hoàn thành (admin đánh dấu «completed»).
                            <strong>Dự kiến</strong> — phần nhà xe tính theo % tour trên <?= (int) $revenue['don_xac_nhan'] ?> đơn đã xác nhận.
                            Đã hoàn thành: <?= (int) $revenue['don_hoan_thanh'] ?> đơn.
                        </p>
                    </div>

                    <?php if ($lichConfirmed !== []): ?>
                    <h2 class="portal-section-title">Lịch chạy sắp tới (có đơn đã xác nhận)</h2>
                    <?php portal_render_confirmed_schedules_table($conn, $lichConfirmed, true); ?>
                    <p style="font-size:13px;color:var(--text-muted);margin:12px 0 28px;">
                        <a href="<?= SITE_URL ?>/portal/nha-xe/lich-chay-xe.php" style="color:var(--primary);font-weight:600;">Xem toàn bộ lịch chạy →</a>
                    </p>
                    <?php endif; ?>
                <?php endif; ?>

                <div class="portal-cards">
                    <a class="portal-card" href="<?= SITE_URL ?>/portal/nha-xe/xe.php">
                        <div class="icon"><i class="fas fa-shuttle-van"></i></div>
                        <h3>Xe của tôi</h3>
                        <p>Thêm, sửa biển số và số chỗ cho từng xe.</p>
                    </a>
                    <a class="portal-card" href="<?= SITE_URL ?>/portal/nha-xe/lich-chay-xe.php">
                        <div class="icon"><i class="fas fa-route"></i></div>
                        <h3>Lịch chạy xe</h3>
                        <p>Xem ngày chạy, khách đặt và trạng thái chốt lịch.</p>
                    </a>
                </div>
            </div>

<?php 
// [Dòng 87 - 87]: Nạp phần kết thúc giao diện trang quản trị cổng thông tin
require __DIR__ . '/../../includes/portal-layout-end.php';
