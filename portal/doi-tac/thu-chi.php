<?php
require_once __DIR__ . '/../../includes/config.php';

if (!is_doi_tac_portal_user()) {
    redirect_to_role_home();
}

$conn = getConnection();
$dt_id = linked_doi_tac_diem_id();
$pageTitle = 'Đối soát dự kiến';
$portalKind = 'doi_tac';
$portalNav = 'taichinh';
require __DIR__ . '/../../includes/portal-layout-start.php';

if ($dt_id <= 0) {
    echo '<div class="admin-container"><p style="background:#fff3cd;padding:16px;border-radius:8px;">Tài khoản chưa được gán đối tác.</p></div>';
    require __DIR__ . '/../../includes/portal-layout-end.php';
    exit;
}

$rows = $conn->query(
    "SELECT brs.so_tien, brs.created_at, b.ma_don, b.tong_tien, t.ten_tour, lk.ngay_khai_hanh
     FROM booking_revenue_split brs
     INNER JOIN tblbooking b ON brs.booking_id = b.B_ID
     INNER JOIN tbtour t ON b.Tour_ID = t.Tour_ID
     INNER JOIN lich_khai_hanh lk ON b.schedule_id = lk.id
     WHERE brs.part_key = 'doi_tac' AND lk.doi_tac_diem_id = $dt_id
     ORDER BY brs.id DESC LIMIT 100"
)->fetch_all(MYSQLI_ASSOC);
?>

<div class="admin-container" style="max-width:900px;margin:0 auto;">
    <h1 style="margin-bottom:8px;">Đối soát dự kiến (phần đối tác)</h1>
    <p style="color:var(--text-muted);margin-bottom:20px;">Số tiền được phân bổ khi admin đánh dấu đơn «completed» (tham khảo, không thay thế kế toán).</p>
    <?php if ($rows === []): ?>
        <p style="color:var(--text-muted);">Chưa có bản ghi chia doanh thu cho đơn vị của bạn.</p>
    <?php else: ?>
        <table style="width:100%;border-collapse:collapse;font-size:14px;background:var(--white);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;">
            <tr style="background:var(--bg);text-align:left;">
                <th style="padding:10px;">Mã đơn</th>
                <th style="padding:10px;">Tour</th>
                <th style="padding:10px;">Ngày chạy</th>
                <th style="padding:10px;text-align:right;">Phần đối tác</th>
            </tr>
            <?php foreach ($rows as $r): ?>
                <tr style="border-bottom:1px solid var(--border);">
                    <td style="padding:10px;"><?= sanitize($r['ma_don']) ?></td>
                    <td style="padding:10px;"><?= sanitize($r['ten_tour']) ?></td>
                    <td style="padding:10px;"><?= !empty($r['ngay_khai_hanh']) ? date('d/m/Y', strtotime($r['ngay_khai_hanh'])) : '—' ?></td>
                    <td style="padding:10px;text-align:right;font-weight:600;"><?= formatPrice($r['so_tien']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../../includes/portal-layout-end.php';
