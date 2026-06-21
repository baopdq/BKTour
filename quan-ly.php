<?php
// [Dòng 1 - 7]: Nạp cấu hình hệ thống, thư viện bảng điều khiển điều hướng và tự động chuyển hướng nếu người dùng đã đăng nhập.
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/portal_dashboard.php';

if (isLoggedIn()) {
    redirect_to_role_home();
}

// [Dòng 9 - 11]: Xác định tiêu đề cho trang và gọi tệp header.php.
$pageTitle = 'Khu quản lý';
require __DIR__ . '/includes/header.php';

// [Dòng 12 - 36]: Kiểm tra phiên bản tệp tin CSS portal-dashboard.css và khai báo danh sách các vai trò quản trị (Nhà xe, Điều phối, Admin) kèm đường dẫn tương ứng.
$portalCss = __DIR__ . '/css/portal-dashboard.css';
$portalCssVer = is_file($portalCss) ? (string) filemtime($portalCss) : '1';
$roles = [
    [
        'key' => 'nha_xe',
        'icon' => 'fa-bus',
        'title' => 'Nhà xe',
        'desc' => 'Quản lý xe, biển số và lịch chạy được gán cho đơn vị vận chuyển.',
        'path' => 'portal/nha-xe/',
    ],
    [
        'key' => 'dieu_phoi',
        'icon' => 'fa-headset',
        'title' => 'Nhân viên',
        'desc' => 'Theo dõi lịch khởi hành, đơn đặt tour và đối soát với đối tác.',
        'path' => 'portal/dieu-phoi/',
    ],
    [
        'key' => 'admin',
        'icon' => 'fa-user-shield',
        'title' => 'Quản trị viên',
        'desc' => 'Quản lý tour, đơn hàng, người dùng và cấu hình hệ thống.',
        'path' => 'admin/',
    ],
];
?>

<?php
// [Dòng 39 - 40]: Liên kết tệp tin CSS giao diện quản trị với mã phiên bản động để tránh lưu nhớ đệm (cache browser).
?>
<link rel="stylesheet" href="<?= SITE_URL ?>/css/portal-dashboard.css?v=<?= htmlspecialchars($portalCssVer, ENT_QUOTES, 'UTF-8') ?>">

<?php
// [Dòng 41 - 50]: Giao diện giới thiệu khu quản lý chung, hướng dẫn đăng nhập và nút đăng ký cho khách hàng mới.
?>
<div class="container" style="margin-top: 100px; margin-bottom: 80px; max-width: 1100px;">
    <h1 style="margin-bottom: 12px; text-align: center;">Khu quản lý TayNamBo</h1>
    <p style="text-align: center; color: var(--text-muted); max-width: 640px; margin: 0 auto 8px; line-height: 1.65;">
        Mỗi loại tài khoản có khu quản lý riêng. Đăng nhập để vào đúng khu vực của bạn — hệ thống tự chuyển hướng theo vai trò.
    </p>
    <p style="text-align: center; margin-bottom: 8px;">
        <a href="<?= SITE_URL ?>/dang-nhap.php" class="btn-primary" style="padding: 12px 28px;">Đăng nhập</a>
        <a href="<?= SITE_URL ?>/dang-ky.php" class="btn-outline" style="padding: 12px 28px; margin-left: 8px;">Đăng ký khách</a>
    </p>

    <?php
// [Dòng 51 - 64]: Vòng lặp hiển thị danh sách các thẻ điều hướng tương ứng với từng chức vụ quản lý của hệ thống lữ hành.
?>
<div class="portal-hub-grid">
        <?php foreach ($roles as $r): ?>
            <div class="portal-hub-card">
                <div class="hub-icon"><i class="fas <?= $r['icon'] ?>"></i></div>
                <h2><?= sanitize($r['title']) ?></h2>
                <p><?= sanitize($r['desc']) ?></p>
                <a href="<?= SITE_URL ?>/dang-nhap.php?redirect=<?= rawurlencode($r['path']) ?>"
                   class="btn-outline" style="display: inline-block; padding: 10px 20px;">
                    Đăng nhập <?= sanitize($r['title']) ?>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php
// [Dòng 66 - 67]: Nạp chân trang để hoàn tất bố cục HTML của giao diện.
require __DIR__ . '/includes/footer.php';
?>

