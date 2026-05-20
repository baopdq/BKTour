<?php
require_once __DIR__ . '/../../includes/config.php';

$pageTitle = 'Lịch & đơn điều phối';
$portalKind = 'dieu_phoi';
$portalNav = 'home';
require __DIR__ . '/../../includes/portal-layout-start.php';

$conn = getConnection();
lich_khai_hanh_apply_auto_chot($conn);

$rows = $conn->query(
    "SELECT lk.id, lk.tour_id, lk.ngay_khai_hanh, lk.so_cho_con, lk.gio_xuat_phat, lk.diem_don_chinh,
        t.ten_tour,
        (SELECT COALESCE(SUM(b.so_nguoi_lon + b.so_tre_em), 0) FROM tblbooking b
            WHERE b.schedule_id = lk.id AND b.trang_thai_don <> 'cancelled') AS da_dat
     FROM lich_khai_hanh lk
     INNER JOIN tbtour t ON lk.tour_id = t.Tour_ID
     WHERE lk.ngay_khai_hanh >= CURDATE() AND COALESCE(lk.da_chot, 0) = 0
     ORDER BY lk.ngay_khai_hanh ASC, lk.id ASC
     LIMIT 150"
)->fetch_all(MYSQLI_ASSOC);

$recent = $conn->query(
    "SELECT b.B_ID, b.ma_don, b.trang_thai_don, b.trang_thai_tt, b.tong_tien, b.created_at, t.ten_tour, c.Cu_Name
     FROM tblbooking b
     JOIN tbtour t ON b.Tour_ID = t.Tour_ID
     JOIN tblcustomer c ON b.Cu_ID = c.Cu_ID
     ORDER BY b.created_at DESC LIMIT 20"
)->fetch_all(MYSQLI_ASSOC);
?>

<div class="admin-container" style="max-width:1100px;margin:0 auto;">
    <h1 style="margin-bottom:8px;">Lịch sắp chạy</h1>
    <p style="color:var(--text-muted);margin-bottom:20px;">Theo dõi chỗ trống và số khách đã đặt (tất cả tour).</p>
    <div style="overflow-x:auto;background:var(--white);border:1px solid var(--border);border-radius:var(--radius);">
        <table style="width:100%;border-collapse:collapse;font-size:14px;">
            <tr style="background:var(--bg);text-align:left;">
                <th style="padding:10px;">Ngày</th>
                <th style="padding:10px;">Tour</th>
                <th style="padding:10px;">Chỗ trống</th>
                <th style="padding:10px;">Đã đặt</th>
                <th style="padding:10px;">Giờ / đón</th>
            </tr>
            <?php foreach ($rows as $r): ?>
                <tr style="border-bottom:1px solid var(--border);">
                    <td style="padding:10px;"><?= date('d/m/Y', strtotime($r['ngay_khai_hanh'])) ?></td>
                    <td style="padding:10px;"><a href="<?= SITE_URL ?>/admin/tour-schedules.php?id=<?= (int) $r['tour_id'] ?>" style="color:var(--primary);"><?= sanitize($r['ten_tour']) ?></a></td>
                    <td style="padding:10px;"><?= (int) $r['so_cho_con'] ?></td>
                    <td style="padding:10px;"><?= (int) $r['da_dat'] ?></td>
                    <td style="padding:10px;"><small><?= sanitize($r['gio_xuat_phat'] ?? '') ?><?php if (!empty($r['diem_don_chinh'])): ?><br><?= nl2br(sanitize($r['diem_don_chinh'])) ?><?php endif; ?></small></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>

    <h2 style="margin:32px 0 12px;font-size:18px;">Đơn gần đây</h2>
    <div style="overflow-x:auto;background:var(--white);border:1px solid var(--border);border-radius:var(--radius);">
        <table style="width:100%;border-collapse:collapse;font-size:14px;">
            <tr style="background:var(--bg);">
                <th style="padding:10px;text-align:left;">Mã</th>
                <th style="padding:10px;text-align:left;">Khách</th>
                <th style="padding:10px;text-align:left;">Tour</th>
                <th style="padding:10px;">TT đơn</th>
                <th style="padding:10px;">TT TT</th>
                <th style="padding:10px;text-align:right;">Tiền</th>
            </tr>
            <?php foreach ($recent as $b): ?>
                <tr style="border-bottom:1px solid var(--border);">
                    <td style="padding:10px;"><a href="<?= SITE_URL ?>/admin/booking-detail.php?id=<?= (int) $b['B_ID'] ?>"><?= sanitize($b['ma_don']) ?></a></td>
                    <td style="padding:10px;"><?= sanitize($b['Cu_Name']) ?></td>
                    <td style="padding:10px;"><?= sanitize($b['ten_tour']) ?></td>
                    <td style="padding:10px;"><?= sanitize($b['trang_thai_don']) ?></td>
                    <td style="padding:10px;"><?= sanitize($b['trang_thai_tt']) ?></td>
                    <td style="padding:10px;text-align:right;"><?= formatPrice($b['tong_tien']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../../includes/portal-layout-end.php';
