<?php
require_once __DIR__ . '/../../includes/config.php';

if (!is_nha_xe_portal_user()) {
    redirect_to_role_home();
}

$conn = getConnection();
$nha_id = linked_nha_xe_id();
$ten_nha = '';
if ($nha_id > 0) {
    $row = $conn->query("SELECT ten_nha_xe FROM nha_xe WHERE id = $nha_id AND trang_thai = 'active'")->fetch_assoc();
    $ten_nha = $row['ten_nha_xe'] ?? '';
}
$xe = 0;
if ($nha_id > 0) {
    $xe = (int) $conn->query("SELECT COUNT(*) c FROM xe WHERE trang_thai = 'active' AND nha_xe_id = $nha_id")->fetch_assoc()['c'];
}

$pageTitle = 'Khu nhà xe';
$portalKind = 'nha_xe';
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
                .alert-warn { background: #fff3cd; border: 1px solid #ffc107; color: #856404; padding: 16px; border-radius: var(--radius); margin-bottom: 24px; font-size: 14px; }
            </style>

            <div class="admin-container">
                <h1 style="margin-bottom: 8px;">Quản lý nhà xe</h1>
                <?php if ($nha_id <= 0 || $ten_nha === ''): ?>
                    <div class="alert-warn">
                        Tài khoản <strong>chủ nhà xe</strong> chưa được gán với một nhà xe trong hệ thống. Vui lòng liên hệ quản trị viên để được liên kết đúng đơn vị vận chuyển.
                    </div>
                <?php else: ?>
                    <p style="color: var(--text-muted); margin-bottom: 20px;">
                        Đơn vị: <strong><?= sanitize($ten_nha) ?></strong> — Quản lý xe và xem lịch chạy được gán cho đơn vị của bạn.
                    </p>
                    <div style="display:flex;gap:16px;margin-bottom:24px;flex-wrap:wrap;">
                        <div style="background:var(--white);border:1px solid var(--border);border-radius:var(--radius);padding:16px 20px;min-width:140px;">
                            <div style="font-size:13px;color:var(--text-muted);">Xe hoạt động</div>
                            <strong style="font-size:22px;color:var(--primary);"><?= $xe ?></strong>
                        </div>
                    </div>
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

<?php require __DIR__ . '/../../includes/portal-layout-end.php'; ?>
