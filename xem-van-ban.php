<?php
// [Dòng 1 - 12]: Nạp cấu hình hệ thống, thư viện quản lý tài liệu và kiểm tra phiên đăng nhập người dùng (chuyển về đăng nhập kèm lưu redirect URL nếu chưa đăng nhập).
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/tour_documents.php';

if (!isLoggedIn()) {
    $q = 'xem-van-ban.php?' . http_build_query(array_filter([
        'loai' => $_GET['loai'] ?? '',
        'booking_id' => $_GET['booking_id'] ?? '',
        'return' => $_GET['return'] ?? '',
    ]));
    redirect(SITE_URL . '/dang-nhap.php?redirect=' . rawurlencode($q));
}

// [Dòng 14 - 19]: Đọc mã văn bản (`loai`/`ma`) và ID đơn hàng từ tham số GET. Quay lại trang chủ nếu tham số không hợp lệ.
$ma = trim((string) ($_GET['loai'] ?? $_GET['ma'] ?? ''));
$bookingId = (int) ($_GET['booking_id'] ?? $_GET['id'] ?? 0);

if ($ma === '' || $bookingId <= 0) {
    redirect(SITE_URL . '/');
}

// [Dòng 21 - 37]: Lấy kết nối CSDL, đối soát thông tin văn bản trong danh mục hệ thống và gọi hàm sinh fragment hiển thị tài liệu. Trả về mã lỗi 403 hoặc 404 tương ứng nếu lỗi quyền hạn hoặc không tồn tại.
$conn = getConnection();
$registry = tour_documents_registry();
$meta = $registry[$ma] ?? null;

if ($meta === null) {
    http_response_code(404);
    $pageTitle = 'Không tìm thấy văn bản';
} else {
    $fragment = tour_document_render($conn, $ma, $bookingId, 'fragment');
    if ($fragment === null) {
        http_response_code(403);
        $pageTitle = 'Không có quyền quản lý';
        $fragment = '';
    } else {
        $pageTitle = (string) ($meta['title'] ?? 'Văn bản');
    }
}

// [Dòng 39 - 45]: Xác định đường dẫn quay lại (back URL) an toàn cho người dùng tùy theo vai trò (khách hàng hoặc quản trị viên/điều phối) và lấy link file CSS in ấn.
$fallback = SITE_URL . '/van-ban-don-dat.php?id=' . $bookingId;
if (isAdmin() || current_user_role() === 'dieu_phoi') {
    $fallback = SITE_URL . '/admin/van-ban-tour.php?booking_id=' . $bookingId;
}
$backUrl = tour_documents_safe_return($_GET['return'] ?? '', $fallback);
$cssUrl = tour_documents_print_css_url();
?>
<?php
// [Dòng 46 - 54]: Cấu trúc khung xương HTML và liên kết các file CSS giao diện tổng thể cùng font chữ biểu tượng FontAwesome.
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> — Du Lịch Tây Nam Bộ</title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/css/style.css">
    <link rel="stylesheet" href="<?= htmlspecialchars($cssUrl, ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        /* [Dòng 55 - 88]: Các khai báo CSS nội bộ tạo giao diện xem văn bản chuyên nghiệp: Thanh tác vụ cố định phía trên, các nút bấm thao tác nhanh, hiệu ứng trang in, và quy tắc ẩn thanh công cụ khi in ra giấy thực tế. */
        body.doc-viewer-body { margin: 0; background: #eef1f4; font-family: "Be Vietnam Pro", system-ui, sans-serif; }
        .doc-viewer-top {
            position: sticky; top: 0; z-index: 200;
            background: #1e8449; color: #fff;
            padding: 12px 20px;
            display: flex; flex-wrap: wrap; align-items: center; gap: 12px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.12);
        }
        .doc-viewer-top a.brand { color: #fff; text-decoration: none; font-weight: 600; display: flex; align-items: center; gap: 8px; }
        .doc-viewer-top .doc-title { flex: 1; font-size: 15px; opacity: 0.95; min-width: 160px; }
        .doc-viewer-actions { display: flex; gap: 10px; flex-wrap: wrap; }
        .doc-viewer-actions a, .doc-viewer-actions button {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 9px 16px; border-radius: 8px; border: none;
            font-size: 14px; font-weight: 600; cursor: pointer; text-decoration: none;
        }
        .doc-btn-back { background: #fff; color: #1e8449; }
        .doc-btn-print { background: #d35400; color: #fff; }
        .doc-viewer-wrap {
            max-width: 900px; margin: 24px auto 48px; padding: 0 16px;
        }
        .doc-viewer-wrap .doc-page { margin: 0 auto; font-family: "Times New Roman", Times, serif !important; }
        .doc-viewer-wrap .doc-page * { font-family: "Times New Roman", Times, serif !important; }
        .doc-error-box {
            background: #fff; border-radius: 12px; padding: 32px; text-align: center;
            border: 1px solid #e8f4ec;
        }
        @media print {
            .doc-viewer-top { display: none !important; }
            body.doc-viewer-body { background: #fff; }
            .doc-viewer-wrap { margin: 0; padding: 0; max-width: none; }
        }
    </style>
</head>
<body class="doc-viewer-body doc-print-root">
    <!-- [Dòng 90 - 100]: Thanh tác vụ đầu trang xem tài liệu (no-print) gồm logo thương hiệu, tên văn bản và các nút bấm Quay lại / In tài liệu nhanh -->
    <header class="doc-viewer-top no-print">
        <a href="<?= SITE_URL ?>/" class="brand"><i class="fas fa-compass"></i> Tây Nam Bộ</a>
        <span class="doc-title"><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></span>
        <div class="doc-viewer-actions">
            <a href="<?= htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') ?>" class="doc-btn-back"><i class="fas fa-arrow-left"></i> Quay lại</a>
            <?php if ($fragment !== ''): ?>
            <button type="button" class="doc-btn-print" onclick="window.print()"><i class="fas fa-print"></i> In</button>
            <?php endif; ?>
        </div>
    </header>

    <!-- [Dòng 102 - 111]: Vùng hiển thị nội dung tài liệu chính: Nạp nội dung tài liệu dạng HTML hoặc in khung thông báo lỗi không có quyền truy cập -->
    <main class="doc-viewer-wrap">
        <?php if ($fragment === ''): ?>
            <div class="doc-error-box">
                <p>Không thể hiển thị văn bản này (không tồn tại hoặc bạn không có quyền).</p>
                <p style="margin-top:16px;"><a href="<?= htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') ?>" class="doc-btn-back" style="display:inline-block;">← Quay lại</a></p>
            </div>
        <?php else: ?>
            <?= $fragment ?>
        <?php endif; ?>
    </main>
</body>
<!-- [Dòng 113 - 114]: Kết thúc trang tài liệu xem văn bản -->
</html>
