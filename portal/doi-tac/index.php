<?php
// [Dòng 2 - 2]: Nạp cấu hình hệ thống
require_once __DIR__ . '/../../includes/config.php';

// [Dòng 4 - 6]: Kiểm tra xem người dùng có quyền truy cập trang đối tác không
if (!is_doi_tac_portal_user()) {
    redirect_to_role_home();
}

// [Dòng 8 - 16]: Lấy kết nối CSDL và thông tin đơn vị đối tác theo tài khoản đăng nhập
$conn = getConnection();
$dt_id = linked_doi_tac_diem_id();
$error = '';
$success = '';

$row = null;
if ($dt_id > 0) {
    $row = $conn->query("SELECT d.*, td.Dest_Name FROM tbl_destination_partner d LEFT JOIN tbl_destination td ON d.dest_id = td.Dest_ID WHERE d.id = $dt_id AND d.trang_thai = 'active'")->fetch_assoc();
}

// [Dòng 18 - 26]: Hiển thị cảnh báo nếu tài khoản chưa được gán đơn vị đối tác hoạt động
if ($dt_id <= 0 || !$row) {
    $pageTitle = 'Hồ sơ đối tác';
    $portalKind = 'doi_tac';
    $portalNav = 'home';
    require __DIR__ . '/../../includes/portal-layout-start.php';
    echo '<div class="admin-container"><p style="background:#fff3cd;padding:16px;border-radius:8px;">Tài khoản <strong>đối tác</strong> chưa được gán với một đơn vị địa điểm. Liên hệ quản trị.</p></div>';
    require __DIR__ . '/../../includes/portal-layout-end.php';
    exit;
}

// [Dòng 28 - 48]: Xử lý cập nhật thông tin đơn vị khi đối tác thực hiện gửi biểu mẫu (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dest_id = (int) ($_POST['dest_id'] ?? 0);
    $ten = trim((string) ($_POST['ten_don_vi'] ?? ''));
    $lh = trim((string) ($_POST['nguoi_lien_he'] ?? ''));
    $dt = trim((string) ($_POST['dien_thoai'] ?? ''));
    $em = trim((string) ($_POST['email'] ?? ''));
    $gc = trim((string) ($_POST['ghi_chu'] ?? ''));

    if ($dest_id <= 0 || $ten === '') {
        $error = 'Chọn điểm đến và nhập tên đơn vị.';
    } else {
        $ten_e = $conn->real_escape_string($ten);
        $lh_e = $conn->real_escape_string($lh);
        $dt_e = $conn->real_escape_string($dt);
        $em_e = $conn->real_escape_string($em);
        $gc_e = $conn->real_escape_string($gc);
        $conn->query("UPDATE tbl_destination_partner SET dest_id=$dest_id, ten_don_vi='$ten_e', nguoi_lien_he='$lh_e', dien_thoai='$dt_e', email='$em_e', ghi_chu='$gc_e' WHERE id=$dt_id");
        $success = 'Đã cập nhật hồ sơ đơn vị.';
        $row = $conn->query("SELECT d.*, td.Dest_Name FROM tbl_destination_partner d LEFT JOIN tbl_destination td ON d.dest_id = td.Dest_ID WHERE d.id = $dt_id")->fetch_assoc();
    }
}

// [Dòng 50 - 55]: Lấy danh sách điểm đến để hiển thị lựa chọn và nạp phần mở đầu layout
$dests = $conn->query('SELECT Dest_ID, Dest_Name FROM tbl_destination ORDER BY Dest_Name')->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Hồ sơ đối tác';
$portalKind = 'doi_tac';
$portalNav = 'home';
require __DIR__ . '/../../includes/portal-layout-start.php';
?>

            <?php // [Dòng 58 - 65]: Định nghĩa các lớp CSS nội bộ phục vụ định dạng biểu mẫu hồ sơ đối tác ?>
            <style>
                .admin-container { max-width: 720px; margin: 0 auto; }
                .card { background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 24px; }
                .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
                @media (max-width: 700px) { .form-grid { grid-template-columns: 1fr; } }
                label { display: block; font-weight: 600; margin-bottom: 6px; font-size: 14px; }
                input, select, textarea { width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: var(--radius-sm); font-size: 14px; }
            </style>

            <?php // [Dòng 67 - 82]: Hiển thị tiêu đề, thông báo trạng thái cập nhật và liên kết nhanh tới lịch chạy xe ?>
            <div class="admin-container">
                <h1 style="margin-bottom: 8px;">Hồ sơ đơn vị</h1>
                <p style="color: var(--text-muted); margin-bottom: 20px;">Cập nhật thông tin liên hệ và địa điểm gắn với đơn vị của bạn.</p>

                <?php if ($error): ?>
                    <div class="card" style="background:#f8d7da;color:#721c24;margin-bottom:16px;"><?= sanitize($error) ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="card" style="background:#d4edda;color:#155724;margin-bottom:16px;"><?= sanitize($success) ?></div>
                <?php endif; ?>

                <div class="card" style="margin-bottom:20px;background:linear-gradient(135deg,#e8f6fc 0%,#f9fdfa 100%);border-color:#b8dce8;">
                    <h2 style="margin:0 0 8px;font-size:17px;"><i class="fas fa-bus" style="color:var(--primary);"></i> Tour &amp; đón khách</h2>
                    <p style="margin:0 0 12px;color:var(--text-muted);font-size:14px;line-height:1.5;">Xem danh sách tour có gán đơn vị bạn, nhà xe / xe phục vụ và thứ tự ngày giờ để phối hợp đón khách.</p>
                    <a href="<?= SITE_URL ?>/portal/doi-tac/lich-tour.php" class="btn-primary" style="display:inline-block;padding:10px 18px;text-decoration:none;">Mở danh sách tour &amp; xe</a>
                </div>
                        <?php // [Dòng 83 - 119]: Phần hiển thị các trường nhập liệu thông tin đơn vị đối tác và nút lưu thay đổi ?>
                        <div class="form-grid">
                            <div>
                                <label>Điểm đến *</label>
                                <select name="dest_id" required>
                                    <option value="">— Chọn —</option>
                                    <?php foreach ($dests as $d): ?>
                                        <option value="<?= (int) $d['Dest_ID'] ?>" <?= (int) $row['dest_id'] === (int) $d['Dest_ID'] ? 'selected' : '' ?>><?= sanitize($d['Dest_Name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label>Tên đơn vị *</label>
                                <input type="text" name="ten_don_vi" required value="<?= sanitize($row['ten_don_vi'] ?? '') ?>">
                            </div>
                            <div>
                                <label>Người liên hệ</label>
                                <input type="text" name="nguoi_lien_he" value="<?= sanitize($row['nguoi_lien_he'] ?? '') ?>">
                            </div>
                            <div>
                                <label>Điện thoại</label>
                                <input type="text" name="dien_thoai" value="<?= sanitize($row['dien_thoai'] ?? '') ?>">
                            </div>
                            <div>
                                <label>Email</label>
                                <input type="email" name="email" value="<?= sanitize($row['email'] ?? '') ?>">
                            </div>
                            <div style="grid-column:1/-1;">
                                <label>Ghi chú</label>
                                <textarea name="ghi_chu" rows="3"><?= sanitize($row['ghi_chu'] ?? '') ?></textarea>
                            </div>
                        </div>
                        <div style="margin-top:16px;">
                            <button type="submit" class="btn-primary" style="padding:10px 20px;">Lưu thay đổi</button>
                        </div>
                    </form>
                </div>
            </div>

<?php 
// [Dòng 121 - 121]: Nạp phần kết thúc giao diện trang quản trị cổng thông tin
require __DIR__ . '/../../includes/portal-layout-end.php'; ?>
