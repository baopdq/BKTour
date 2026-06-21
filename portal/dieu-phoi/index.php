<?php
// [Dòng 2 - 3]: Nạp các tệp cấu hình hệ thống và thư viện các hàm bảng điều khiển cổng thông tin
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/portal_dashboard.php';

// [Dòng 5 - 7]: Kiểm tra quyền đăng nhập và vai trò người dùng, yêu cầu vai trò điều phối (dieu_phoi)
if (!isLoggedIn() || current_user_role() !== 'dieu_phoi') {
    redirect_to_role_home();
}

// [Dòng 9 - 13]: Lấy kết nối CSDL, áp dụng tự động chốt lịch khởi hành, và truy vấn thống kê vận hành, doanh thu, lịch chạy sắp tới
$conn = getConnection();
departure_schedule_apply_auto_chot($conn);
$stats = portal_stats_staff($conn);
$revenue = portal_revenue_staff($conn);
$lichConfirmed = portal_schedules_confirmed_upcoming($conn, null, 15);

// [Dòng 15 - 18]: Thiết lập các biến cấu hình giao diện cổng thông tin điều phối và nạp phần mở đầu layout
$pageTitle = 'Khu nhân viên vận hành';
$portalKind = 'dieu_phoi';
$portalNav = 'home';
require __DIR__ . '/../../includes/portal-layout-start.php';
?>

<?php // [Dòng 21 - 72]: Hiển thị giao diện tổng quan bao gồm thẻ thống kê, biểu đồ doanh thu, danh mục lối tắt quản lý và bảng lịch chạy xe ?>
<div class="admin-container" style="max-width:1100px;margin:0 auto;">
    <h1 style="margin-bottom:8px;">Tổng quan vận hành</h1>
    <p class="portal-page-intro">Theo dõi doanh thu, đơn xác nhận và lịch chạy xe sắp tới — dành cho nhân viên điều phối.</p>

    <div class="portal-stat-grid">
        <div class="portal-stat-box">
            <div class="label">Đơn chờ xác nhận</div>
            <div class="value"><?= $stats['pending_orders'] ?></div>
        </div>
        <div class="portal-stat-box">
            <div class="label">Doanh thu đơn XN</div>
            <div class="value" style="font-size:17px;"><?= formatPrice($revenue['tong_don_xac_nhan']) ?></div>
        </div>
        <div class="portal-stat-box">
            <div class="label">Đơn đã xác nhận</div>
            <div class="value"><?= $revenue['don_xac_nhan'] ?></div>
        </div>
        <div class="portal-stat-box">
            <div class="label">Đã phân chia (HT)</div>
            <div class="value" style="font-size:17px;"><?= formatPrice($revenue['da_phan_chia']) ?></div>
        </div>
    </div>

    <div class="portal-revenue-panel">
        <h2><i class="fas fa-chart-line"></i> Doanh thu hệ thống</h2>
        <p class="hint">
            <strong>Doanh thu đơn xác nhận:</strong> tổng giá trị <?= (int) $revenue['don_xac_nhan'] ?> đơn đang ở trạng thái «confirmed».
            <strong>Đã phân chia:</strong> tổng các khoản chia (web, HDV, nhà xe, đối tác) từ <?= (int) $revenue['don_hoan_thanh'] ?> đơn hoàn thành — <?= formatPrice($revenue['tong_don_hoan_thanh']) ?> giá trị đơn.
        </p>
    </div>

    <div class="portal-cards" style="margin-bottom:32px;">
        <a class="portal-card" href="<?= SITE_URL ?>/portal/dieu-phoi/don-hang.php">
            <div class="icon"><i class="fas fa-suitcase"></i></div>
            <h3>Quản lý đơn</h3>
            <p>Lọc và mở chi tiết đơn đặt tour theo trạng thái.</p>
        </a>
        <a class="portal-card" href="<?= SITE_URL ?>/portal/dieu-phoi/doi-soat-doi-tac.php">
            <div class="icon"><i class="fas fa-balance-scale"></i></div>
            <h3>Đối soát đối tác</h3>
            <p>Theo dõi thu chi và trạng thái đối soát theo tháng.</p>
        </a>
        <a class="portal-card" href="<?= SITE_URL ?>/portal/dieu-phoi/don-hang.php?status=confirmed">
            <div class="icon"><i class="fas fa-check-circle"></i></div>
            <h3>Đơn đã xác nhận</h3>
            <p>Xem <?= (int) $revenue['don_xac_nhan'] ?> đơn confirmed và lịch đi kèm.</p>
        </a>
    </div>

    <h2 class="portal-section-title">Lịch chạy sắp tới (có đơn đã xác nhận)</h2>
    <?php portal_render_confirmed_schedules_table($conn, $lichConfirmed, false); ?>
</div>

<?php 
// [Dòng 74 - 74]: Nạp phần kết thúc giao diện trang quản trị cổng thông tin
require __DIR__ . '/../../includes/portal-layout-end.php'; ?>