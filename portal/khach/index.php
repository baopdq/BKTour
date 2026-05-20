<?php
require_once __DIR__ . '/../../includes/config.php';

$pageTitle = 'Tổng quan — Khách hàng';
$portalKind = 'khach';
$portalNav = 'home';
require __DIR__ . '/../../includes/portal-layout-start.php';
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
            </style>

            <div class="admin-container">
                <h1 style="margin-bottom: 8px;">Xin chào, <?= sanitize($_SESSION['ho_ten'] ?? '') ?></h1>
                <p style="color: var(--text-muted); margin-bottom: 28px; max-width: 640px;">
                    Đây là khu quản lý dành cho khách hàng: xem đơn tour, cập nhật hồ sơ và mật khẩu. Giao diện giống trang quản trị để dễ thao tác trên mọi thiết bị.
                </p>

                <div class="portal-cards">
                    <a class="portal-card" href="<?= SITE_URL ?>/dat-tour-cua-toi.php">
                        <div class="icon"><i class="fas fa-suitcase"></i></div>
                        <h3>Đơn đặt tour</h3>
                        <p>Xem trạng thái và chi tiết các chuyến đã đặt.</p>
                    </a>
                    <a class="portal-card" href="<?= SITE_URL ?>/ho-so.php">
                        <div class="icon"><i class="fas fa-user"></i></div>
                        <h3>Hồ sơ</h3>
                        <p>Cập nhật họ tên, số điện thoại và địa chỉ.</p>
                    </a>
                    <a class="portal-card" href="<?= SITE_URL ?>/doi-mat-khau.php">
                        <div class="icon"><i class="fas fa-key"></i></div>
                        <h3>Đổi mật khẩu</h3>
                        <p>Bảo mật tài khoản với mật khẩu mới.</p>
                    </a>
                    <a class="portal-card" href="<?= SITE_URL ?>/danh-sach-tour.php">
                        <div class="icon"><i class="fas fa-map-marked-alt"></i></div>
                        <h3>Đặt tour mới</h3>
                        <p>Khám phá tour và đặt chỗ trực tuyến.</p>
                    </a>
                </div>
            </div>

<?php require __DIR__ . '/../../includes/portal-layout-end.php'; ?>
