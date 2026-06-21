<?php
require_once __DIR__ . '/../../includes/config.php';

// [Dòng 4 - 6]: Kiểm tra trạng thái đăng nhập và quyền Admin. Nếu không phải Admin, chuyển hướng sang trang đăng nhập.
if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/dang-nhap.php?redirect=' . rawurlencode('admin/doi-tac/'));
}

// [Dòng 8 - 10]: Kết nối CSDL và khởi tạo các biến thông báo lỗi, thành công.
$conn = getConnection();
$error = '';
$success = '';

// [Dòng 12 - 19]: Xử lý yêu cầu ẩn (xóa mềm) đối tác thông qua GET 'action=delete' và chuyển trạng thái về 'inactive'.
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    if ($id > 0) {
        $conn->query("UPDATE tbl_destination_partner SET trang_thai = 'inactive' WHERE id = $id");
    }
    header('Location: index.php');
    exit();
}

// [Dòng 21 - 46]: Xử lý POST để thêm mới đối tác hoặc lưu cập nhật thông tin đối tác hiện có.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dest_id = (int) ($_POST['dest_id'] ?? 0);
    $ten = trim((string) ($_POST['ten_don_vi'] ?? ''));
    $lh = trim((string) ($_POST['nguoi_lien_he'] ?? ''));
    $dt = trim((string) ($_POST['dien_thoai'] ?? ''));
    $em = trim((string) ($_POST['email'] ?? ''));
    $gc = trim((string) ($_POST['ghi_chu'] ?? ''));
    $edit_id = (int) ($_POST['edit_id'] ?? 0);

    if ($dest_id <= 0 || $ten === '') {
        $error = 'Chọn điểm đến và nhập tên đơn vị.';
    } else {
        $ten_e = $conn->real_escape_string($ten);
        $lh_e = $conn->real_escape_string($lh);
        $dt_e = $conn->real_escape_string($dt);
        $em_e = $conn->real_escape_string($em);
        $gc_e = $conn->real_escape_string($gc);
        if ($edit_id > 0) {
            $conn->query("UPDATE tbl_destination_partner SET dest_id=$dest_id, ten_don_vi='$ten_e', nguoi_lien_he='$lh_e', dien_thoai='$dt_e', email='$em_e', ghi_chu='$gc_e' WHERE id=$edit_id");
            $success = 'Đã cập nhật đối tác.';
        } else {
            $conn->query("INSERT INTO tbl_destination_partner (dest_id, ten_don_vi, nguoi_lien_he, dien_thoai, email, ghi_chu) VALUES ($dest_id, '$ten_e', '$lh_e', '$dt_e', '$em_e', '$gc_e')");
            $success = 'Đã thêm đối tác.';
        }
    }
}

// [Dòng 48 - 54]: Lấy thông tin chi tiết đối tác cần sửa khi tham số GET 'edit' tồn tại.
$editRow = null;
if (isset($_GET['edit'])) {
    $eid = (int) $_GET['edit'];
    if ($eid > 0) {
        $editRow = $conn->query("SELECT * FROM tbl_destination_partner WHERE id = $eid")->fetch_assoc();
    }
}

// [Dòng 56 - 61]: Lấy danh sách điểm đến và toàn bộ đối tác điểm đến đang hoạt động (active) để hiển thị.
$dests = $conn->query('SELECT Dest_ID, Dest_Name FROM tbl_destination ORDER BY Dest_Name')->fetch_all(MYSQLI_ASSOC);
$rows = $conn->query("SELECT d.*, td.Dest_Name
    FROM tbl_destination_partner d
    LEFT JOIN tbl_destination td ON d.dest_id = td.Dest_ID
    WHERE d.trang_thai = 'active'
    ORDER BY td.Dest_Name, d.ten_don_vi")->fetch_all(MYSQLI_ASSOC);

// [Dòng 63 - 66]: Cấu hình tiêu đề trang quản trị, menu điều hướng đang chọn và nạp tệp layout bắt đầu.
$pageTitle = 'Đối tác địa điểm';
$adminApp = 'partners';
$adminNav = 'partners';
require __DIR__ . '/../includes/layout-start.php';
?>

            <style>
                .admin-container { max-width: 1000px; margin: 0 auto; }
                .card { background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 24px; margin-bottom: 24px; }
                .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
                @media (max-width: 700px) { .form-grid { grid-template-columns: 1fr; } }
                label { display: block; font-weight: 600; margin-bottom: 6px; font-size: 14px; }
                input, select, textarea { width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: var(--radius-sm); font-size: 14px; }
                table { width: 100%; border-collapse: collapse; }
                th, td { padding: 12px; text-align: left; border-bottom: 1px solid var(--border); font-size: 14px; }
                th { background: var(--bg); }
            </style>

            <div class="admin-container">
                <div style="margin-bottom:16px;">
                    <p style="margin:0;color:var(--text-muted);font-size:14px;">Homestay, khu du lịch, hướng dẫn địa phương… Gán đối tác khi tạo <strong>lịch khởi hành</strong> trong khu Admin tour.</p>
                </div>

                <?php if ($error): ?>
                    <div class="card" style="background:#f8d7da;color:#721c24;border-color:#f5c6cb;"><?= sanitize($error) ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="card" style="background:#d4edda;color:#155724;border-color:#c3e6cb;"><?= sanitize($success) ?></div>
                <?php endif; ?>

                <div class="card">
                    <h2 style="margin:0 0 16px;font-size:18px;"><?= $editRow ? 'Sửa đối tác' : 'Thêm đối tác' ?></h2>
                    <form method="post">
                        <?php if ($editRow): ?>
                            <input type="hidden" name="edit_id" value="<?= (int) $editRow['id'] ?>">
                        <?php endif; ?>
                        <div class="form-grid">
                            <div>
                                <label>Điểm đến *</label>
                                <select name="dest_id" required>
                                    <option value="">— Chọn —</option>
                                    <?php foreach ($dests as $d): ?>
                                        <option value="<?= (int) $d['Dest_ID'] ?>" <?= ($editRow && (int) $editRow['dest_id'] === (int) $d['Dest_ID']) ? 'selected' : '' ?>><?= sanitize($d['Dest_Name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label>Tên đơn vị *</label>
                                <input type="text" name="ten_don_vi" required value="<?= sanitize($editRow['ten_don_vi'] ?? '') ?>">
                            </div>
                            <div>
                                <label>Người liên hệ</label>
                                <input type="text" name="nguoi_lien_he" value="<?= sanitize($editRow['nguoi_lien_he'] ?? '') ?>">
                            </div>
                            <div>
                                <label>Điện thoại</label>
                                <input type="text" name="dien_thoai" value="<?= sanitize($editRow['dien_thoai'] ?? '') ?>">
                            </div>
                            <div>
                                <label>Email</label>
                                <input type="email" name="email" value="<?= sanitize($editRow['email'] ?? '') ?>">
                            </div>
                            <div style="grid-column:1/-1;">
                                <label>Ghi chú</label>
                                <textarea name="ghi_chu" rows="2"><?= sanitize($editRow['ghi_chu'] ?? '') ?></textarea>
                            </div>
                        </div>
                        <div style="margin-top:16px;display:flex;gap:10px;">
                            <button type="submit" class="btn-primary" style="padding:10px 20px;">Lưu</button>
                            <?php if ($editRow): ?>
                                <a href="index.php" class="btn-outline" style="padding:10px 20px;">Hủy sửa</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>

                <div class="card">
                    <h2 style="margin:0 0 16px;font-size:18px;">Danh sách</h2>
                    <?php if (count($rows) === 0): ?>
                        <p style="color:var(--text-muted);">Chưa có đối tác.</p>
                    <?php else: ?>
                        <div style="overflow-x:auto;">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Điểm đến</th>
                                        <th>Đơn vị</th>
                                        <th>Liên hệ</th>
                                        <th style="width:140px;">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rows as $r): ?>
                                        <tr>
                                            <td><?= sanitize($r['Dest_Name'] ?? '—') ?></td>
                                            <td><strong><?= sanitize($r['ten_don_vi']) ?></strong></td>
                                            <td><?= sanitize($r['nguoi_lien_he'] ?? '') ?><br><small style="color:var(--text-muted);"><?= sanitize($r['dien_thoai'] ?? '') ?></small></td>
                                            <td>
                                                <a href="?edit=<?= (int) $r['id'] ?>" style="color:var(--primary);margin-right:8px;">Sửa</a>
                                                <a href="?action=delete&id=<?= (int) $r['id'] ?>" onclick="return confirm('Ẩn đối tác này?');" style="color:#c0392b;">Ẩn</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

<?php require __DIR__ . '/../includes/layout-end.php'; ?>
