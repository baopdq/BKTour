<?php
require_once __DIR__ . '/../../includes/config.php';

// [Dòng 4 - 6]: Kiểm tra trạng thái đăng nhập và quyền truy cập Admin của người dùng.
if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/dang-nhap.php?redirect=' . rawurlencode('admin/nha-xe/'));
}

// [Dòng 8 - 10]: Khởi tạo kết nối CSDL và đếm số lượng nhà xe và xe hoạt động để phục vụ hiển thị số liệu thống kê.
$conn = getConnection();
$nha = (int) $conn->query("SELECT COUNT(*) c FROM tbl_transport_provider WHERE trang_thai = 'active'")->fetch_assoc()['c'];
$xe = (int) $conn->query("SELECT COUNT(*) c FROM tbl_vehicle WHERE trang_thai = 'active'")->fetch_assoc()['c'];

// [Dòng 12 - 15]: Cấu hình tiêu đề trang quản trị, menu điều hướng đang hoạt động và nạp tệp layout bắt đầu layout-start.php.
$pageTitle = 'Khu vực nhà xe';
$adminApp = 'transport';
$adminNav = 'transport-home';
require __DIR__ . '/../includes/layout-start.php';
?>

            <style>
                .admin-container { max-width: 960px; margin: 0 auto; }
                .portal-cards { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 20px; margin-top: 8px; }
                .portal-card {
                    background: var(--white); border: 1px solid var(--border); border-radius: var(--radius);
                    padding: 24px; text-decoration: none; color: inherit; display: block;
                    transition: box-shadow 0.2s, border-color 0.2s;
                }
                .portal-card:hover { box-shadow: 0 8px 24px rgba(39,174,96,0.12); border-color: var(--primary); }
                .portal-card h3 { margin: 0 0 8px; font-size: 18px; color: var(--text); }
                .portal-card p { margin: 0; font-size: 14px; color: var(--text-muted); line-height: 1.5; }
                .portal-card .icon { font-size: 28px; color: var(--primary); margin-bottom: 12px; }
                .stat-row { display: flex; gap: 16px; margin-bottom: 24px; flex-wrap: wrap; }
                .stat-mini { background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 16px 20px; min-width: 140px; }
                .stat-mini strong { font-size: 22px; color: var(--primary); }
            </style>

            <div class="admin-container">
                <h1 style="margin-bottom: 8px;">Quản lý nhà xe</h1>
                <p style="color: var(--text-muted); margin-bottom: 24px;">Đơn vị vận chuyển và từng xe phục vụ lịch tour. Gán xe trong <a href="<?= SITE_URL ?>/admin/tours.php" style="color:var(--primary);">Admin → Tour → Lịch &amp; xe</a>.</p>

                <div class="stat-row">
                    <div class="stat-mini"><div style="font-size:13px;color:var(--text-muted);">Nhà xe hoạt động</div><strong><?= $nha ?></strong></div>
                    <div class="stat-mini"><div style="font-size:13px;color:var(--text-muted);">Xe hoạt động</div><strong><?= $xe ?></strong></div>
                </div>

                <div class="portal-cards">
                    <a class="portal-card" href="<?= SITE_URL ?>/admin/nha-xe/cong-ty.php">
                        <div class="icon"><i class="fas fa-building"></i></div>
                        <h3>Công ty / đơn vị</h3>
                        <p>Thêm, sửa, ẩn nhà xe đối tác.</p>
                    </a>
                    <a class="portal-card" href="<?= SITE_URL ?>/admin/nha-xe/xe.php">
                        <div class="icon"><i class="fas fa-shuttle-van"></i></div>
                        <h3>Danh sách xe</h3>
                        <p>Biển số, loại xe, số ghế theo từng nhà xe.</p>
                    </a>
                    <a class="portal-card" href="<?= SITE_URL ?>/admin/nha-xe/lich-chay-xe.php">
                        <div class="icon"><i class="fas fa-route"></i></div>
                        <h3>Lịch chạy xe</h3>
                        <p>Ngày chạy, khách đã đặt, chốt / mở đặt chỗ.</p>
                    </a>
                </div>
            </div>

<?php require __DIR__ . '/../includes/layout-end.php'; ?>
