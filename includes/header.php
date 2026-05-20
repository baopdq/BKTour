<?php require_once __DIR__ . '/config.php'; ?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle . ' - ' . SITE_NAME, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : htmlspecialchars(SITE_NAME, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></title>
    <?php
    $styleCssPath = dirname(__DIR__) . '/css/style.css';
    $styleCssVer = is_file($styleCssPath) ? (string) filemtime($styleCssPath) : '1';
    ?>
    <link rel="stylesheet" href="<?= SITE_URL ?>/css/style.css?v=<?= htmlspecialchars($styleCssVer, ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Be+Vietnam+Pro:wght@300;400;500;600&display=swap" rel="stylesheet">
<!-- Chu de Tay Nam Bo -->
<style>
:root {
    --primary: #00897b !important;
    --primary-light: #26a69a !important;
    --primary-dark: #00695c !important;
    --accent: #ff9800 !important;
    --accent-dark: #e65100 !important;
    --text: #2c3e50 !important;
    --text-muted: #7f8c8d !important;
    --bg: #f9fdfa !important;
    --border: #e8f4ec !important;
}
.button, .btn-primary, .home_slider_nav, .cta_slider_nav, .search_button { background: var(--primary) !important; color: #fff !important; }
.button:hover, .btn-primary:hover, .btn-outline:hover { background: var(--accent) !important; border-color: var(--accent) !important; color: #fff !important;}
.btn-outline { border-color: var(--primary) !important; color: var(--primary) !important; }
.top_bar, .footer { background: var(--primary-dark) !important; }
.contact_info_text, .intro_title, .logo_text, .logo-text, .section_title h2 { color: var(--primary) !important; }
.contact_info_title, .price, .logo_text strong, .logo-text strong, .offers_price { color: var(--accent) !important; }
.rating i, .stars i { color: #f1c40f !important; }
.tour-badge.hot, .offers_rating { background: var(--accent) !important; }
.tour-badge.sale { background: var(--primary) !important; }
.main_nav_item a:hover, .main_nav_item.active a { color: var(--accent) !important; }
.intro_item_overlay { background: rgba(39, 174, 96, 0.6) !important; }
</style>
<?php if (!empty($extraHead)) { echo $extraHead; } ?>
</head>
<body<?= !empty($bodyClass) ? ' class="' . htmlspecialchars($bodyClass, ENT_QUOTES, 'UTF-8') . '"' : '' ?>>

<!-- HEADER -->
<header class="header" id="mainHeader">
    <div class="container">
        <div class="header-inner">
            <a href="<?= SITE_URL ?>" class="logo">
                <i class="fas fa-compass logo-icon"></i>
                <span class="logo-text">TayNam<strong>Bo</strong></span>
            </a>

            <nav class="nav-menu" id="navMenu">
                <a href="<?= SITE_URL ?>">Trang Chủ</a>
                <a href="<?= SITE_URL ?>/gioi-thieu.php">Giới Thiệu</a>
                <a href="<?= SITE_URL ?>/danh-sach-tour.php">Tour Du Lịch</a>
                <a href="<?= SITE_URL ?>/uu-dai.php">Ưu Đãi</a>
                <div class="nav-dropdown">
                    <a href="#">Điểm Đến <i class="fas fa-chevron-down"></i></a>
                    <div class="dropdown-menu">
                        <a href="<?= SITE_URL ?>/danh-sach-tour.php?danh_muc=tour-trong-nuoc"><i class="fas fa-map-marker-alt"></i> Cần Thơ — Bến Ninh Kiều</a>
                        <a href="<?= SITE_URL ?>/danh-sach-tour.php?danh_muc=tour-nuoc-ngoai"><i class="fas fa-water"></i> Châu Đốc — rừng tràm Trà Sư</a>
                        <a href="<?= SITE_URL ?>/danh-sach-tour.php?danh_muc=tour-bien-dao"><i class="fas fa-umbrella-beach"></i> Phú Quốc — Hà Tiên</a>
                    </div>
                </div>
                <a href="<?= SITE_URL ?>/tin-tuc.php">Tin Tức</a>
                <a href="<?= SITE_URL ?>/lien-he.php">Liên Hệ</a>
            </nav>

            <div class="header-actions">
                <?php if (isLoggedIn()): ?>
                    <div class="user-menu">
                        <button class="btn-user">
                            <i class="fas fa-user-circle"></i>
                            <span><?= sanitize($_SESSION['ho_ten']) ?></span>
                            <i class="fas fa-chevron-down"></i>
                        </button>
                        <div class="user-dropdown">
                            <a href="<?= SITE_URL ?>/ho-so.php"><i class="fas fa-user"></i> Tài Khoản</a>
                            <a href="<?= SITE_URL ?>/dat-tour-cua-toi.php"><i class="fas fa-suitcase"></i> Đơn Đặt Tour</a>
                            <?php
                            $dash = account_dashboard_href();
                            if ($dash):
                            ?>
                                <a href="<?= htmlspecialchars($dash, ENT_QUOTES, 'UTF-8') ?>"><i class="fas fa-th-large"></i> <?= sanitize(account_dashboard_label()) ?></a>
                            <?php endif; ?>
                            <hr>
                            <a href="<?= SITE_URL ?>/php/logout.php"><i class="fas fa-sign-out-alt"></i> Đăng Xuất</a>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="<?= SITE_URL ?>/dang-nhap.php" class="btn-outline">Đăng Nhập</a>
                    <a href="<?= SITE_URL ?>/dang-ky.php" class="btn-primary">Đăng Ký</a>
                <?php endif; ?>
                <button class="btn-hamburger" id="btnHamburger">
                    <span></span><span></span><span></span>
                </button>
            </div>
        </div>
    </div>
</header>
