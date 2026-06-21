<?php
/**
 * Layout “khu quản lý” giống admin, theo vai trò.
 * Trước khi include: require config, đặt $pageTitle, $portalKind ('khach'|'nha_xe'|'doi_tac'|'dieu_phoi'), $portalNav (chuỗi key active).
 */
// [Dòng 6 - 11]: Đảm bảo các biến bắt buộc ($pageTitle, $portalKind, $portalNav) được khởi tạo đầy đủ trước khi kết xuất giao diện portal.
if (!isset($pageTitle)) {
    $pageTitle = 'Tài khoản';
}
if (!isset($portalKind) || !isset($portalNav)) {
    die('Thiếu $portalKind hoặc $portalNav cho portal layout.');
}

// [Dòng 13 - 18]: Xác thực người dùng, nếu chưa đăng nhập thì ghi nhớ trang yêu cầu và điều hướng về trang đăng nhập.
if (!isLoggedIn()) {
    $req = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : 'portal/';
    $path = parse_url($req, PHP_URL_PATH);
    $q = $path !== false && $path !== '' ? ltrim(str_replace('\\', '/', $path), '/') : 'portal/';
    redirect('dang-nhap.php?redirect=' . rawurlencode($q));
}

// [Dòng 20 - 32]: Kiểm tra phân quyền: Đảm bảo vai trò tài khoản khớp với loại portal mong muốn, nếu không khớp sẽ chuyển về đúng trang chủ của vai trò đó.
$r = current_user_role();
if ($portalKind === 'khach' && $r !== 'customer') {
    redirect_to_role_home();
}
if ($portalKind === 'nha_xe' && $r !== 'nha_xe') {
    redirect_to_role_home();
}
if ($portalKind === 'doi_tac' && $r !== 'doi_tac') {
    redirect_to_role_home();
}
if ($portalKind === 'dieu_phoi' && $r !== 'dieu_phoi') {
    redirect_to_role_home();
}

// [Dòng 34 - 37]: Tạo chữ cái đầu tiên từ tên đầy đủ của người dùng để hiển thị biểu tượng hình tròn thay ảnh đại diện.
$portalName = $_SESSION['ho_ten'] ?? 'Người dùng';
$portalInitial = function_exists('mb_substr')
    ? mb_strtoupper(mb_substr($portalName, 0, 1, 'UTF-8'), 'UTF-8')
    : strtoupper(substr($portalName, 0, 1));

// [Dòng 39 - 48]: Khởi tạo hàm định dạng lớp CSS active cho menu được chọn và ánh xạ tên nhãn tiếng Việt tương ứng với vai trò.
$navClass = static function (string $key) use ($portalNav): string {
    return $portalNav === $key ? 'admin-nav-item active' : 'admin-nav-item';
};

$roleBadge = [
    'khach' => 'Khách hàng',
    'nha_xe' => 'Nhà xe',
    'doi_tac' => 'Đối tác địa điểm',
    'dieu_phoi' => 'Nhân viên vận hành',
][$portalKind] ?? 'Tài khoản';

// [Dòng 50 - 52]: Tính toán dấu thời gian chỉnh sửa tệp tin CSS portal để thực hiện cơ chế chống lưu cache trên trình duyệt.
$portalCssPath = dirname(__DIR__) . '/css/portal-dashboard.css';
$portalCssVer = is_file($portalCssPath) ? (string) filemtime($portalCssPath) : '1';
?>
<!-- [Dòng 53 - 85]: Thẻ khai báo HTML5, thẻ head nạp thư viện biểu tượng FontAwesome, các tệp tin CSS định dạng phong cách quản trị và định nghĩa màu sắc chủ đạo. -->
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/css/style.css">
    <link rel="stylesheet" href="<?= SITE_URL ?>/css/portal-dashboard.css?v=<?= htmlspecialchars($portalCssVer, ENT_QUOTES, 'UTF-8') ?>">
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
        .portal-role-pill {
            display: block; margin: 10px 14px 0; padding: 8px 12px; border-radius: 10px; font-size: 12px; font-weight: 600;
            background: rgba(255,255,255,0.08); color: rgba(255,255,255,0.9); border: 1px solid rgba(255,255,255,0.12);
        }
    </style>
</head>
<body class="admin-app">
<div class="admin-layout">
    <!-- [Dòng 88 - 121]: Thanh menu biên (Sidebar) hiển thị Logo, Nhãn vai trò hiện tại và danh mục liên kết điều hướng phù hợp riêng cho từng phân hệ (khách hàng, nhà xe, đối tác, nhân viên điều phối). -->
    <aside class="admin-sidebar">
        <div class="logo" style="display:flex;align-items:center;gap:10px;">
            <i class="fas fa-compass logo-icon"></i>
            <span class="logo-text">Tây Nam<strong>Bộ</strong></span>
        </div>
        <span class="portal-role-pill"><?= htmlspecialchars($roleBadge, ENT_QUOTES, 'UTF-8') ?></span>
        <nav class="admin-nav" style="margin-top:14px;">
            <?php if ($portalKind === 'khach'): ?>
                <div class="nav-section-title">Tài khoản</div>
                <a href="<?= SITE_URL ?>/portal/khach/index.php" class="<?= $navClass('home') ?>"><i class="fas fa-th-large"></i> Tổng quan</a>
                <a href="<?= SITE_URL ?>/dat-tour-cua-toi.php" class="<?= $navClass('bookings') ?>"><i class="fas fa-suitcase"></i> Đơn đặt tour</a>
                <a href="<?= SITE_URL ?>/ho-so.php" class="<?= $navClass('profile') ?>"><i class="fas fa-user"></i> Hồ sơ</a>
                <a href="<?= SITE_URL ?>/doi-mat-khau.php" class="<?= $navClass('password') ?>"><i class="fas fa-key"></i> Đổi mật khẩu</a>
            <?php elseif ($portalKind === 'nha_xe'): ?>
                <div class="nav-section-title">Nhà xe</div>
                <a href="<?= SITE_URL ?>/portal/nha-xe/index.php" class="<?= $navClass('home') ?>"><i class="fas fa-home"></i> Trang chủ</a>
                <a href="<?= SITE_URL ?>/portal/nha-xe/xe.php" class="<?= $navClass('xe') ?>"><i class="fas fa-shuttle-van"></i> Xe của tôi</a>
                <a href="<?= SITE_URL ?>/portal/nha-xe/lich-chay-xe.php" class="<?= $navClass('lich') ?>"><i class="fas fa-route"></i> Lịch chạy xe</a>
            <?php elseif ($portalKind === 'doi_tac'): ?>
                <div class="nav-section-title">Đối tác</div>
                <a href="<?= SITE_URL ?>/portal/doi-tac/index.php" class="<?= $navClass('home') ?>"><i class="fas fa-landmark"></i> Hồ sơ đơn vị</a>
                <a href="<?= SITE_URL ?>/portal/doi-tac/lich-tour.php" class="<?= $navClass('lich') ?>"><i class="fas fa-calendar-alt"></i> Tour &amp; đón khách</a>
                <a href="<?= SITE_URL ?>/portal/doi-tac/thu-chi.php" class="<?= $navClass('taichinh') ?>"><i class="fas fa-balance-scale"></i> Đối soát dự kiến</a>
            <?php elseif ($portalKind === 'dieu_phoi'): ?>
                <div class="nav-section-title">Nhân viên</div>
                <a href="<?= SITE_URL ?>/portal/dieu-phoi/index.php" class="<?= $navClass('home') ?>"><i class="fas fa-th-large"></i> Tổng quan</a>
                <a href="<?= SITE_URL ?>/portal/dieu-phoi/don-hang.php" class="<?= $navClass('donhang') ?>"><i class="fas fa-suitcase"></i> Đơn đặt tour</a>
                <a href="<?= SITE_URL ?>/portal/dieu-phoi/doi-soat-doi-tac.php" class="<?= $navClass('doisoat') ?>"><i class="fas fa-balance-scale"></i> Đối soát đối tác</a>
            <?php endif; ?>
            <hr style="border-color:rgba(255,255,255,0.08);margin:12px">
            <a href="<?= SITE_URL ?>/" class="admin-nav-item" target="_blank" rel="noopener"><i class="fas fa-external-link-alt"></i> Xem website</a>
            <a href="<?= SITE_URL ?>/php/logout.php" class="admin-nav-item" style="color:#ff6b6b"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a>
        </nav>
    </aside>

    <!-- [Dòng 124 - 137]: Khối nội dung chính (main content) bắt đầu bằng thanh thanh tiêu đề trên cùng (topbar) hiển thị tiêu đề trang, ngày tháng và avatar/tên người dùng đang đăng nhập. -->
    <main class="admin-main">
        <div class="admin-topbar">
            <div>
                <h2 style="font-size:18px;font-weight:600;margin:0"><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h2>
                <p style="font-size:13px;color:var(--text-muted);margin:4px 0 0"><?= date('l, d/m/Y') ?></p>
            </div>
            <div style="display:flex;align-items:center;gap:12px">
                <div style="display:flex;align-items:center;gap:8px">
                    <div style="width:36px;height:36px;border-radius:50%;background:var(--primary);display:flex;align-items:center;justify-content:center;color:var(--white);font-weight:600">
                        <?= htmlspecialchars($portalInitial, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                    <span style="font-size:14px;font-weight:500"><?= sanitize($portalName) ?></span>
                </div>
            </div>
        </div>

        <div class="admin-content">
