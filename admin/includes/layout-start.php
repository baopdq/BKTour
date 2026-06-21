<?php
/**
 * Giao diện admin dùng chung. Trước khi include: đã require config.php, kiểm tra quyền admin,
 * và đặt $pageTitle, $adminNav, và tùy chọn $adminApp = 'main'|'transport'|'partners' (khu quản trị).
 */
if (!isset($pageTitle)) {
    $pageTitle = 'Admin';
}
if (!isset($adminNav)) {
    $adminNav = '';
}
if (!isset($adminApp)) {
    $adminApp = 'main';
}
$adminName = $_SESSION['ho_ten'] ?? 'Admin';
$adminInitial = function_exists('mb_substr')
    ? mb_strtoupper(mb_substr($adminName, 0, 1, 'UTF-8'), 'UTF-8')
    : strtoupper(substr($adminName, 0, 1));
$navClass = static function (string $key) use ($adminNav): string {
    return $adminNav === $key ? 'admin-nav-item active' : 'admin-nav-item';
};
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Be+Vietnam+Pro:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #27ae60 !important;
            --primary-light: #2ecc71 !important;
            --primary-dark: #1e8449 !important;
            --accent: #d35400 !important;
            --accent-dark: #a04000 !important;
            --text: #2c3e50 !important;
            --text-muted: #7f8c8d !important;
            --bg: #f9fdfa !important;
            --border: #e8f4ec !important;
        }
        .admin-app .button, .admin-app .btn-primary { background: var(--primary) !important; color: #fff !important; }
        .admin-app .btn-primary:hover, .admin-app .btn-outline:hover { background: var(--accent) !important; border-color: var(--accent) !important; color: #fff !important; }
        .admin-app .btn-outline { border-color: var(--primary) !important; color: var(--primary) !important; }
        .admin-app .admin-nav-item.active { background: var(--accent) !important; color: #fff !important; }
        .admin-portal-tabs { display: flex; flex-direction: column; gap: 6px; padding: 0 14px 18px; margin-top: 4px; }
        .admin-portal-tab {
            display: block; text-align: center; padding: 10px 12px; border-radius: 10px; font-size: 13px; font-weight: 600;
            text-decoration: none; color: rgba(255,255,255,0.85); background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.1);
        }
        .admin-portal-tab:hover { background: rgba(255,255,255,0.12); color: #fff; }
        .admin-portal-tab.active { background: var(--accent) !important; border-color: var(--accent); color: #fff !important; }
    </style>
</head>
<body class="admin-app">
<div class="admin-layout">
    <aside class="admin-sidebar">
        <div class="logo" style="display:flex;align-items:center;gap:10px;">
            <i class="fas fa-compass logo-icon"></i>
            <span class="logo-text">Tây Nam<strong>Bộ</strong></span>
        </div>
        <?php
        $portalTabClass = static function (string $app) use ($adminApp): string {
            return $adminApp === $app ? 'admin-portal-tab active' : 'admin-portal-tab';
        };
        ?>
        <div class="admin-portal-tabs">
            <a href="<?= SITE_URL ?>/admin/index.php" class="<?= $portalTabClass('main') ?>"><i class="fas fa-user-shield"></i> Quản trị</a>
            <a href="<?= SITE_URL ?>/admin/nha-xe/index.php" class="<?= $portalTabClass('transport') ?>"><i class="fas fa-bus"></i> Nhà xe</a>
            <a href="<?= SITE_URL ?>/admin/doi-tac/index.php" class="<?= $portalTabClass('partners') ?>"><i class="fas fa-handshake"></i> Đối tác</a>
        </div>
        <span class="portal-role-pill" style="margin:10px 14px 0;display:block;padding:8px 12px;border-radius:10px;font-size:12px;font-weight:600;background:rgba(255,255,255,0.08);color:rgba(255,255,255,0.9);border:1px solid rgba(255,255,255,0.12);">Quản trị viên</span>
        <nav class="admin-nav">
            <?php if ($adminApp === 'main'): ?>
            <div class="nav-section-title">Tổng quan</div>
            <a href="<?= SITE_URL ?>/admin/index.php" class="<?= $navClass('dashboard') ?>"><i class="fas fa-th-large"></i> Dashboard</a>

            <div class="nav-section-title">Quản lý tour</div>
            <a href="<?= SITE_URL ?>/admin/tours.php" class="<?= $navClass('tours') ?>"><i class="fas fa-map-marked-alt"></i> Danh sách tour</a>
            <a href="<?= SITE_URL ?>/admin/tour-weekly-slots.php" class="<?= $navClass('tour-weekly') ?>"><i class="fas fa-calendar-week"></i> Lịch tuần</a>
            <a href="<?= SITE_URL ?>/admin/tour-add.php" class="<?= $navClass('tour-add') ?>"><i class="fas fa-plus-circle"></i> Thêm tour</a>
            <a href="<?= SITE_URL ?>/admin/tour-categories.php" class="<?= $navClass('categories') ?>"><i class="fas fa-tags"></i> Danh mục</a>

            <div class="nav-section-title">Đơn hàng</div>
            <a href="<?= SITE_URL ?>/admin/bookings.php" class="<?= $navClass('bookings') ?>"><i class="fas fa-suitcase"></i> Đơn đặt tour</a>

            <div class="nav-section-title">Hệ thống</div>
            <a href="<?= SITE_URL ?>/admin/users.php" class="<?= $navClass('users') ?>"><i class="fas fa-users"></i> Người dùng</a>
            <a href="<?= SITE_URL ?>/admin/settings.php" class="<?= $navClass('settings') ?>"><i class="fas fa-cog"></i> Cài đặt</a>
            <?php elseif ($adminApp === 'transport'): ?>
            <div class="nav-section-title">Nhà xe</div>
            <a href="<?= SITE_URL ?>/admin/nha-xe/index.php" class="<?= $navClass('transport-home') ?>"><i class="fas fa-home"></i> Trang chủ nhà xe</a>
            <a href="<?= SITE_URL ?>/admin/nha-xe/cong-ty.php" class="<?= $navClass('nha-xe') ?>"><i class="fas fa-building"></i> Công ty / đơn vị</a>
            <a href="<?= SITE_URL ?>/admin/nha-xe/xe.php" class="<?= $navClass('xe') ?>"><i class="fas fa-shuttle-van"></i> Danh sách xe</a>
            <a href="<?= SITE_URL ?>/admin/nha-xe/lich-chay-xe.php" class="<?= $navClass('lich-chay') ?>"><i class="fas fa-route"></i> Lịch chạy xe</a>
            <?php else: /* partners */ ?>
            <div class="nav-section-title">Đối tác</div>
            <a href="<?= SITE_URL ?>/admin/doi-tac/index.php" class="<?= $navClass('partners') ?>"><i class="fas fa-landmark"></i> Chủ địa điểm</a>
            <?php endif; ?>
            <a href="<?= SITE_URL ?>/" class="admin-nav-item" target="_blank" rel="noopener"><i class="fas fa-external-link-alt"></i> Xem website</a>
            <hr style="border-color:rgba(255,255,255,0.08);margin:12px">
            <a href="<?= SITE_URL ?>/php/logout.php" class="admin-nav-item" style="color:#ff6b6b"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a>
        </nav>
    </aside>

    <main class="admin-main">
        <div class="admin-topbar">
            <div>
                <h2 style="font-size:18px;font-weight:600;margin:0"><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h2>
                <p style="font-size:13px;color:var(--text-muted);margin:4px 0 0"><?= date('l, d/m/Y') ?></p>
            </div>
            <div style="display:flex;align-items:center;gap:12px">
                <div style="display:flex;align-items:center;gap:8px">
                    <div style="width:36px;height:36px;border-radius:50%;background:var(--primary);display:flex;align-items:center;justify-content:center;color:var(--white);font-weight:600">
                        <?= htmlspecialchars($adminInitial, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                    <span style="font-size:14px;font-weight:500"><?= sanitize($adminName) ?></span>
                </div>
            </div>
        </div>

        <div class="admin-content">
