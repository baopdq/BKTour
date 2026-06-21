<?php
// [Dòng 1 - 9]: Nạp cấu hình hệ thống, thư viện xử lý tài liệu tour du lịch và kiểm tra trạng thái đăng nhập; nếu chưa đăng nhập thì chuyển hướng kèm lưu trang chuyển tiếp.
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/tour_documents.php';

if (!isLoggedIn()) {
    $bid = (int) ($_GET['id'] ?? 0);
    $redirect = 'van-ban-don-dat.php' . ($bid > 0 ? '?id=' . $bid : '');
    redirect(SITE_URL . '/dang-nhap.php?redirect=' . rawurlencode($redirect));
}

// [Dòng 11 - 18]: Thiết lập kết nối cơ sở dữ liệu, lấy thông tin ID người dùng và ID đơn hàng gửi lên từ tham số URL.
$conn = getConnection();
$user_id = (int) $_SESSION['user_id'];
$booking_id = (int) ($_GET['id'] ?? $_GET['booking_id'] ?? 0);

if ($booking_id <= 0) {
    redirect(SITE_URL . '/dat-tour-cua-toi.php');
}

// [Dòng 19 - 29]: Tải thông tin chi tiết đơn đặt và kiểm tra quyền truy cập (yêu cầu khách hàng chính chủ sở hữu đơn đặt, hoặc nhân viên điều phối/quản trị viên).
$booking = tour_documents_load_booking($conn, $booking_id);
if (!$booking) {
    redirect(SITE_URL . '/dat-tour-cua-toi.php');
}

$role = current_user_role();
$isStaff = in_array($role, ['admin', 'dieu_phoi'], true);
if ((int) $booking['Cu_ID'] !== $user_id && !$isStaff) {
    redirect(SITE_URL . '/dat-tour-cua-toi.php');
}

// [Dòng 30 - 45]: Kiểm tra danh sách các văn bản khả dụng cho đơn đặt này (ví dụ phiếu xác nhận cọc, hợp đồng lữ hành...) và tiến hành tải/biên dịch văn bản đang chọn.
$docRegistry = tour_documents_for_booking((int) $booking['Cu_ID']);
$activeDocMa = trim((string) ($_GET['van_ban'] ?? ''));
$activeDocMeta = null;
$activeDocHtml = '';

if ($activeDocMa !== '' && isset($docRegistry[$activeDocMa])) {
    $activeDocMeta = $docRegistry[$activeDocMa];
    $activeDocHtml = tour_document_render($conn, $activeDocMa, $booking_id, 'fragment') ?? '';
} elseif ($activeDocMa !== '') {
    $activeDocMa = '';
} elseif ($docRegistry !== []) {
    $activeDocMa = (string) array_key_first($docRegistry);
    $activeDocMeta = $docRegistry[$activeDocMa];
    $activeDocHtml = tour_document_render($conn, $activeDocMa, $booking_id, 'fragment') ?? '';
}

// [Dòng 46 - 52]: Thiết lập tiêu đề trang động theo mã đơn đặt, bổ sung tệp CSS hỗ trợ in ấn tài liệu và nhúng header.php.
$pageTitle = 'Giấy tờ đơn ' . ($booking['ma_don'] ?? '');
$extraHead = '<link rel="stylesheet" href="' . htmlspecialchars(tour_documents_print_css_url(), ENT_QUOTES, 'UTF-8') . '">';
require __DIR__ . '/includes/header.php';

$detailUrl = SITE_URL . '/chi-tiet-don-dat.php?id=' . $booking_id;
$selfBase = SITE_URL . '/van-ban-don-dat.php?id=' . $booking_id;
?>

<?php
// [Dòng 54 - 171]: Định nghĩa hệ thống CSS nội bộ phục vụ việc căn lề các tài liệu văn bản in ấn khổ A4, bố trí cột lựa chọn bên trái và khung xem bên phải, cùng các chỉ thị in @media print.
?>
<style>
    .vb-order-page { padding: 100px 0 60px; }
    .vb-order-head {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        margin-bottom: 28px;
    }
    .vb-order-head h1 { font-size: clamp(22px, 3vw, 28px); margin: 0 0 8px; }
    .vb-order-meta { color: var(--text-muted); font-size: 14px; line-height: 1.6; margin: 0; }
    .vb-order-layout {
        display: grid;
        grid-template-columns: 300px minmax(0, 1fr);
        gap: 24px;
        align-items: start;
    }
    .vb-order-sidebar {
        background: var(--white);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        padding: 18px;
        position: sticky;
        top: 96px;
        max-height: calc(100vh - 120px);
        overflow-y: auto;
    }
    .vb-order-sidebar h2 {
        font-size: 16px;
        margin: 0 0 14px;
    }
    .vb-order-nav { display: flex; flex-direction: column; gap: 8px; }
    .vb-order-nav a {
        display: block;
        padding: 12px 14px;
        border: 1.5px solid var(--border);
        border-radius: var(--radius-sm);
        background: var(--bg);
        transition: var(--transition);
    }
    .vb-order-nav a:hover,
    .vb-order-nav a.is-active {
        border-color: var(--primary);
        background: rgba(21, 127, 109, 0.07);
    }
    .vb-order-nav strong {
        display: block;
        font-size: 14px;
        color: var(--text);
        margin-bottom: 4px;
        line-height: 1.35;
    }
    .vb-order-nav span {
        display: block;
        font-size: 12px;
        color: var(--text-muted);
        line-height: 1.45;
    }
    .vb-order-nav em {
        display: block;
        margin-top: 6px;
        font-size: 11px;
        font-style: normal;
        font-weight: 600;
        color: var(--primary);
    }
    .vb-order-panel {
        background: var(--white);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        overflow: hidden;
    }
    .vb-order-panel-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 14px 18px;
        background: var(--bg);
        border-bottom: 1px solid var(--border);
    }
    .vb-order-panel-head h3 { margin: 0; font-size: 16px; }
    .vb-order-panel-actions { display: flex; gap: 10px; flex-wrap: wrap; }
    .vb-order-panel-body {
        padding: 16px;
        background: #eef1f4;
        overflow-x: auto;
    }
    .vb-order-panel-body .doc-page { margin: 0 auto; }
    .vb-order-empty {
        background: var(--white);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        padding: 48px 24px;
        text-align: center;
        color: var(--text-muted);
    }
    @media (max-width: 900px) {
        .vb-order-layout { grid-template-columns: 1fr; }
        .vb-order-sidebar { position: static; max-height: none; }
    }
    @media print {
        body * { visibility: hidden; }
        .vb-order-panel, .vb-order-panel * { visibility: visible; }
        .vb-order-panel {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            border: none;
        }
        .vb-order-panel-head { display: none !important; }
        .vb-order-panel-body { padding: 0; background: #fff; }
        .header, .footer, .vb-order-head, .vb-order-sidebar { display: none !important; }
    }
</style>

<?php
// [Dòng 173 - 189]: Tạo vùng hiển thị tiêu đề hợp đồng/giấy tờ kèm liên kết quay về trang chi tiết đơn đặt ban đầu.
?>
<div class="container vb-order-page">
    <div class="vb-order-head">
        <div>
            <h1>Giấy tờ &amp; hợp đồng tour</h1>
            <p class="vb-order-meta">
                Mã đơn <strong><?= sanitize($booking['ma_don']) ?></strong>
                · <?= sanitize($booking['ten_tour']) ?>
                <?php if (!empty($booking['ngay_khai_hanh'])): ?>
                    · Khởi hành <?= date('d/m/Y', strtotime($booking['ngay_khai_hanh'])) ?>
                <?php endif; ?>
            </p>
        </div>
        <a href="<?= htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn-outline" style="padding: 10px 18px;">
            <i class="fas fa-arrow-left"></i> Chi tiết đơn
        </a>
    </div>

    <?php
// [Dòng 190 - 196]: Thông báo lỗi khi không có bất kỳ văn bản/giấy tờ nào đủ điều kiện hiển thị cho đơn đặt này.
if ($docRegistry === []): ?>
        <div class="vb-order-empty">
            <p style="margin:0 0 12px;font-size:17px;font-weight:600;color:var(--text);">Không có văn bản khả dụng</p>
            <p style="margin:0;">Bạn không có quyền xem giấy tờ cho đơn này hoặc đơn chưa đủ điều kiện.</p>
            <a href="<?= htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn-primary" style="display:inline-block;margin-top:20px;padding:10px 20px;">Quay lại chi tiết đơn</a>
        </div>
    <?php else: ?>
        <div class="vb-order-layout">
            <?php
// [Dòng 197 - 210]: Thanh bên liệt kê danh sách các liên kết để lựa chọn các loại văn bản/giấy tờ khác nhau.
?>
<aside class="vb-order-sidebar">
                <h2>Danh sách văn bản</h2>
                <nav class="vb-order-nav" aria-label="Chọn văn bản">
                    <?php foreach ($docRegistry as $code => $meta): ?>
                        <a href="<?= htmlspecialchars($selfBase . '&van_ban=' . rawurlencode($code), ENT_QUOTES, 'UTF-8') ?>"
                           class="<?= $activeDocMa === $code ? 'is-active' : '' ?>">
                            <strong><?= sanitize($meta['title']) ?></strong>
                            <span><?= sanitize($meta['desc']) ?></span>
                            <em><?= sanitize($meta['code']) ?></em>
                        </a>
                    <?php endforeach; ?>
                </nav>
            </aside>

            <?php
// [Dòng 212 - 232]: Khung hiển thị nội dung chi tiết của văn bản đang chọn, trang bị nút in ấn nhanh (window.print) và liên kết mở xem toàn màn hình.
?>
<section class="vb-order-panel" id="vb-doc-panel">
                <?php if ($activeDocHtml !== '' && $activeDocMeta): ?>
                    <div class="vb-order-panel-head">
                        <h3><i class="fas fa-file-contract"></i> <?= sanitize($activeDocMeta['title']) ?></h3>
                        <div class="vb-order-panel-actions">
                            <a href="<?= htmlspecialchars(tour_documents_view_url($activeDocMa, $booking_id, 'van-ban-don-dat.php?id=' . $booking_id), ENT_QUOTES, 'UTF-8') ?>"
                               class="btn-outline" style="padding: 8px 16px; font-size: 14px;">Toàn màn hình</a>
                            <button type="button" class="btn-primary" style="padding: 8px 16px; font-size: 14px;" onclick="window.print()">
                                <i class="fas fa-print"></i> In
                            </button>
                        </div>
                    </div>
                    <div class="vb-order-panel-body">
                        <?= $activeDocHtml ?>
                    </div>
                <?php else: ?>
                    <div class="vb-order-empty" style="border:none;border-radius:0;">
                        <p style="margin:0;">Không tải được nội dung văn bản. Vui lòng chọn mẫu khác.</p>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    <?php endif; ?>
</div>

<?php // [Dòng 237 - 238]: Kết nối footer chân trang và ngắt kết nối cơ sở dữ liệu.
require __DIR__ . '/includes/footer.php'; $conn->close(); ?>
