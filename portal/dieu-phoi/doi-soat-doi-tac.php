<?php
// [Dòng 2 - 3]: Nạp tệp cấu hình hệ thống và lược đồ sổ cái đối tác
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/partner_ledger_schema.php';

// [Dòng 5 - 7]: Kiểm tra quyền đăng nhập và vai trò người dùng, yêu cầu vai trò điều phối (dieu_phoi)
if (!isLoggedIn() || current_user_role() !== 'dieu_phoi') {
    redirect_to_role_home();
}

// [Dòng 9 - 13]: Lấy kết nối cơ sở dữ liệu và thiết lập các biến cấu hình giao diện trang đối soát đối tác
$conn = getConnection();
$pageTitle = 'Đối soát đối tác';
$portalKind = 'dieu_phoi';
$portalNav = 'doisoat';
$statusLabels = partner_ledger_status_labels();

// [Dòng 15 - 18]: Lấy giá trị bộ lọc tháng từ tham số GET và kiểm định định dạng (YYYY-MM), mặc định là tháng hiện tại
$month = trim((string) ($_GET['thang'] ?? date('Y-m')));
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}

// [Dòng 20 - 20]: Nạp phần mở đầu giao diện trang quản trị cổng thông tin
require __DIR__ . '/../../includes/portal-layout-start.php';

// [Dòng 22 - 33]: Truy vấn cơ sở dữ liệu tính toán tổng tiền còn lại và số giao dịch chờ duyệt trong tháng của từng đối tác
$summary = $conn->query(
    "SELECT d.id, d.ten_don_vi, td.Dest_Name,
        (SELECT COALESCE(SUM(CASE WHEN l.loai='thu' THEN l.so_tien ELSE -l.so_tien END), 0)
         FROM tbl_partner_ledger l WHERE l.doi_tac_diem_id = d.id
           AND DATE_FORMAT(l.ngay_giao_dich, '%Y-%m') = '" . $conn->real_escape_string($month) . "') AS con_lai,
        (SELECT COUNT(*) FROM tbl_partner_ledger l WHERE l.doi_tac_diem_id = d.id AND l.trang_thai = 'doi_tac_xac_nhan'
           AND DATE_FORMAT(l.ngay_giao_dich, '%Y-%m') = '" . $conn->real_escape_string($month) . "') AS cho_duyet
     FROM tbl_destination_partner d
     LEFT JOIN tbl_destination td ON d.dest_id = td.Dest_ID
     WHERE d.trang_thai = 'active'
     ORDER BY cho_duyet DESC, d.ten_don_vi"
 )->fetch_all(MYSQLI_ASSOC);
?>

<?php // [Dòng 36 - 66]: Hiển thị vùng giao diện chính bao gồm tiêu đề, bộ lọc tháng và bảng thống kê tổng hợp đối soát đối tác ?>
<div class="admin-container" style="max-width:1000px;margin:0 auto;">
    <h1 style="margin-bottom:8px;">Tổng hợp đối soát đối tác</h1>
    <p style="color:var(--text-muted);margin-bottom:20px;">Xem nhanh trạng thái thu chi theo tháng (chỉ quản lý — duyệt tại admin).</p>

    <form method="get" style="margin-bottom:20px;display:flex;gap:10px;align-items:center;">
        <label>Tháng:</label>
        <input type="month" name="thang" value="<?= htmlspecialchars($month, ENT_QUOTES, 'UTF-8') ?>" style="padding:8px;border:1px solid var(--border);border-radius:8px;">
        <button type="submit" class="btn-primary" style="padding:8px 16px;">Xem</button>
    </form>

    <table style="width:100%;border-collapse:collapse;font-size:14px;background:var(--white);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;">
        <tr style="background:var(--bg);text-align:left;">
            <th style="padding:12px;">Đối tác</th>
            <th style="padding:12px;text-align:right;">Còn lại (tháng)</th>
            <th style="padding:12px;">Chờ admin duyệt</th>
        </tr>
        <?php foreach ($summary as $s): ?>
            <tr style="border-top:1px solid var(--border);">
                <td style="padding:12px;"><?= sanitize(trim(($s['Dest_Name'] ?? '') . ' — ' . ($s['ten_don_vi'] ?? ''))) ?></td>
                <td style="padding:12px;text-align:right;font-weight:600;"><?= formatPrice((int) $s['con_lai']) ?></td>
                <td style="padding:12px;">
                    <?php if ((int) ($s['cho_duyet'] ?? 0) > 0): ?>
                        <span style="background:#fff3cd;padding:4px 10px;border-radius:12px;"><?= (int) $s['cho_duyet'] ?> dòng</span>
                    <?php else: ?>
                        <span style="color:var(--text-muted);">—</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>

<?php 
// [Dòng 68 - 68]: Nạp phần kết thúc giao diện trang quản trị cổng thông tin
require __DIR__ . '/../../includes/portal-layout-end.php';
