<?php
require_once __DIR__ . '/../../includes/config.php';

// [Dòng 4 - 6]: Kiểm tra trạng thái đăng nhập và quyền truy cập Admin của người dùng.
if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/dang-nhap.php?redirect=' . rawurlencode('admin/nha-xe/cong-ty.php'));
}

// [Dòng 8 - 10]: Kết nối CSDL và khởi tạo các biến thông báo lỗi, thành công.
$conn = getConnection();
$error = '';
$success = '';

// [Dòng 12 - 19]: Xử lý yêu cầu ẩn (xóa mềm) nhà xe bằng cách chuyển trạng thái sang 'inactive' qua GET 'action=delete'.
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    if ($id > 0) {
        $conn->query("UPDATE tbl_transport_provider SET trang_thai = 'inactive' WHERE id = $id");
    }
    header('Location: cong-ty.php');
    exit();
}

// [Dòng 21 - 43]: Xử lý POST để thêm mới nhà xe đối tác hoặc lưu cập nhật thông tin nhà xe hiện có.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ten = trim((string) ($_POST['ten_nha_xe'] ?? ''));
    $dt = trim((string) ($_POST['dien_thoai'] ?? ''));
    $em = trim((string) ($_POST['email'] ?? ''));
    $gc = trim((string) ($_POST['ghi_chu'] ?? ''));
    $edit_id = (int) ($_POST['edit_id'] ?? 0);

    if ($ten === '') {
        $error = 'Nhập tên nhà xe.';
    } else {
        $ten_e = $conn->real_escape_string($ten);
        $dt_e = $conn->real_escape_string($dt);
        $em_e = $conn->real_escape_string($em);
        $gc_e = $conn->real_escape_string($gc);
        if ($edit_id > 0) {
            $conn->query("UPDATE tbl_transport_provider SET ten_nha_xe='$ten_e', dien_thoai='$dt_e', email='$em_e', ghi_chu='$gc_e' WHERE id=$edit_id");
            $success = 'Đã cập nhật nhà xe.';
        } else {
            $conn->query("INSERT INTO tbl_transport_provider (ten_nha_xe, dien_thoai, email, ghi_chu) VALUES ('$ten_e', '$dt_e', '$em_e', '$gc_e')");
            $success = 'Đã thêm nhà xe.';
        }
    }
}

// [Dòng 45 - 51]: Lấy thông tin chi tiết nhà xe cần chỉnh sửa khi truyền tham số GET 'edit'.
$editRow = null;
if (isset($_GET['edit'])) {
    $eid = (int) $_GET['edit'];
    if ($eid > 0) {
        $editRow = $conn->query("SELECT * FROM tbl_transport_provider WHERE id = $eid")->fetch_assoc();
    }
}

// [Dòng 53]: Lấy danh sách toàn bộ các nhà xe đối tác đang hoạt động (active) để hiển thị ra bảng.
$rows = $conn->query("SELECT * FROM tbl_transport_provider WHERE trang_thai = 'active' ORDER BY ten_nha_xe")->fetch_all(MYSQLI_ASSOC);

// [Dòng 55 - 58]: Cấu hình tiêu đề trang quản trị, thẻ menu điều hướng và nạp tệp layout-start.php.
$pageTitle = 'Công ty nhà xe';
$adminApp = 'transport';
$adminNav = 'nha-xe';
require __DIR__ . '/../includes/layout-start.php';
?>

            <style>
                .admin-container { max-width: 900px; margin: 0 auto; }
                .card { background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 24px; margin-bottom: 24px; }
                label { display: block; font-weight: 600; margin-bottom: 6px; font-size: 14px; }
                input, textarea { width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: var(--radius-sm); font-size: 14px; }
                table { width: 100%; border-collapse: collapse; }
                th, td { padding: 12px; text-align: left; border-bottom: 1px solid var(--border); font-size: 14px; }
                th { background: var(--bg); }
            </style>

            <div class="admin-container">
                <div style="margin-bottom:20px;">
                    <a href="<?= SITE_URL ?>/admin/nha-xe/index.php" style="color:var(--primary);font-size:14px;text-decoration:none;">← Trang chủ nhà xe</a>
                </div>
                <h1 style="margin-bottom: 8px;">Nhà xe đối tác</h1>
                <p style="color: var(--text-muted); margin-bottom: 24px;">Quản lý đơn vị vận chuyển; chi tiết từng xe ở mục «Danh sách xe».</p>

                <?php if ($error): ?>
                    <div class="card" style="background:#f8d7da;color:#721c24;"><?= sanitize($error) ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="card" style="background:#d4edda;color:#155724;"><?= sanitize($success) ?></div>
                <?php endif; ?>

                <div class="card">
                    <h2 style="margin:0 0 16px;font-size:18px;"><?= $editRow ? 'Sửa nhà xe' : 'Thêm nhà xe' ?></h2>
                    <form method="post">
                        <?php if ($editRow): ?>
                            <input type="hidden" name="edit_id" value="<?= (int) $editRow['id'] ?>">
                        <?php endif; ?>
                        <div style="margin-bottom: 14px;">
                            <label>Tên nhà xe *</label>
                            <input type="text" name="ten_nha_xe" required value="<?= sanitize($editRow['ten_nha_xe'] ?? '') ?>">
                        </div>
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:14px;">
                            <div>
                                <label>Điện thoại</label>
                                <input type="text" name="dien_thoai" value="<?= sanitize($editRow['dien_thoai'] ?? '') ?>">
                            </div>
                            <div>
                                <label>Email</label>
                                <input type="email" name="email" value="<?= sanitize($editRow['email'] ?? '') ?>">
                            </div>
                        </div>
                        <div style="margin-bottom: 14px;">
                            <label>Ghi chú</label>
                            <textarea name="ghi_chu" rows="2"><?= sanitize($editRow['ghi_chu'] ?? '') ?></textarea>
                        </div>
                        <div style="display:flex;gap:10px;">
                            <button type="submit" class="btn-primary" style="padding:10px 20px;">Lưu</button>
                            <?php if ($editRow): ?>
                                <a href="cong-ty.php" class="btn-outline" style="padding:10px 20px;">Hủy sửa</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>

                <div class="card">
                    <h2 style="margin:0 0 16px;font-size:18px;">Danh sách</h2>
                    <?php if (count($rows) === 0): ?>
                        <p style="color:var(--text-muted);">Chưa có nhà xe.</p>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr><th>Tên</th><th>Điện thoại</th><th></th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rows as $r): ?>
                                    <tr>
                                        <td><strong><?= sanitize($r['ten_nha_xe']) ?></strong></td>
                                        <td><?= sanitize($r['dien_thoai'] ?? '') ?></td>
                                        <td style="text-align:right;">
                                            <a href="xe.php?nha_xe_id=<?= (int) $r['id'] ?>" style="color:var(--primary);margin-right:8px;">Xe</a>
                                            <a href="?edit=<?= (int) $r['id'] ?>" style="color:var(--primary);margin-right:8px;">Sửa</a>
                                            <a href="?action=delete&id=<?= (int) $r['id'] ?>" onclick="return confirm('Ẩn nhà xe?');" style="color:#c0392b;">Ẩn</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>

<?php require __DIR__ . '/../includes/layout-end.php'; ?>
