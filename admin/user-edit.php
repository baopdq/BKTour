<?php require_once __DIR__ . '/../includes/config.php';

// [Dòng 3 - 5]: Kiểm tra trạng thái đăng nhập và quyền Admin.
if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/dang-nhap.php?redirect=admin/');
}

// [Dòng 7 - 14]: Khởi tạo kết nối CSDL và lấy ID người dùng từ GET URL. Chuyển hướng nếu không hợp lệ.
$conn = getConnection();
$user_id = intval($_GET['id'] ?? 0);
$error = '';
$success = '';

if (!$user_id) {
    redirect(SITE_URL . '/admin/users.php');
}

// [Dòng 16 - 20]: Lấy thông tin tài khoản người dùng từ cơ sở dữ liệu. Chuyển hướng nếu không tồn tại.
$user = $conn->query("SELECT * FROM tbl_customer WHERE Cu_ID = $user_id")->fetch_assoc();
if (!$user) {
    redirect(SITE_URL . '/admin/users.php');
}

// [Dòng 22 - 77]: Xử lý POST để cập nhật hồ sơ người dùng (họ tên, số điện thoại, địa chỉ, vai trò mới và kiểm tra liên kết gán với nhà xe hoặc đối tác tương ứng).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ho_ten = trim($_POST['ho_ten'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $dia_chi = trim($_POST['dia_chi'] ?? '');
    $role_raw = (string) ($_POST['role'] ?? 'customer');
    $role = in_array($role_raw, valid_user_roles(), true) ? $role_raw : 'customer';
    $linked_nha = (int) ($_POST['linked_nha_xe_id'] ?? 0);
    $linked_dt = (int) ($_POST['linked_doi_tac_id'] ?? 0);
    if ($role !== 'nha_xe') {
        $linked_nha = 0;
    }
    if ($role !== 'doi_tac') {
        $linked_dt = 0;
    }

    if ($ho_ten === '' || $phone === '') {
        $error = 'Vui lòng điền đầy đủ thông tin';
    } elseif ($role === 'nha_xe' && $linked_nha <= 0) {
        $error = 'Với vai trò chủ nhà xe, vui lòng chọn nhà xe được gán.';
    } elseif ($role === 'doi_tac' && $linked_dt <= 0) {
        $error = 'Với vai trò đối tác, vui lòng chọn đơn vị địa điểm được gán.';
    } else {
        if ($linked_nha > 0) {
            $ok = $conn->query("SELECT id FROM tbl_transport_provider WHERE id = $linked_nha AND trang_thai = 'active' LIMIT 1");
            if (!$ok || $ok->num_rows === 0) {
                $linked_nha = 0;
            }
        }
        if ($linked_dt > 0) {
            $ok2 = $conn->query("SELECT id FROM tbl_destination_partner WHERE id = $linked_dt AND trang_thai = 'active' LIMIT 1");
            if (!$ok2 || $ok2->num_rows === 0) {
                $linked_dt = 0;
            }
        }
        if ($role === 'nha_xe' && $linked_nha <= 0) {
            $error = 'Nhà xe đã chọn không hợp lệ.';
        } elseif ($role === 'doi_tac' && $linked_dt <= 0) {
            $error = 'Đối tác đã chọn không hợp lệ.';
        } else {
            $n = $conn->real_escape_string($ho_ten);
            $p = $conn->real_escape_string($phone);
            $a = $conn->real_escape_string($dia_chi);
            $r = $conn->real_escape_string($role);
            $lnx = $linked_nha > 0 ? (string) $linked_nha : 'NULL';
            $ldt = $linked_dt > 0 ? (string) $linked_dt : 'NULL';
            $update = "UPDATE tbl_customer SET Cu_Name = '$n', Cu_Phone = '$p', Cu_Address = '$a', role = '$r', linked_nha_xe_id = $lnx, linked_doi_tac_id = $ldt WHERE Cu_ID = $user_id";

            if ($conn->query($update)) {
                $success = 'Cập nhật người dùng thành công!';
                $user = $conn->query("SELECT * FROM tbl_customer WHERE Cu_ID = $user_id")->fetch_assoc();
            } else {
                $error = 'Lỗi: ' . $conn->error;
            }
        }
    }
}

// [Dòng 79 - 86]: Lấy danh sách nhà xe và đối tác địa điểm đang hoạt động để hiển thị tùy chọn liên kết tài khoản.
$nha_opts = $conn->query("SELECT id, ten_nha_xe FROM tbl_transport_provider WHERE trang_thai = 'active' ORDER BY ten_nha_xe")->fetch_all(MYSQLI_ASSOC);
$dt_opts = $conn->query(
    "SELECT d.id, d.ten_don_vi, td.Dest_Name
     FROM tbl_destination_partner d
     LEFT JOIN tbl_destination td ON d.dest_id = td.Dest_ID
     WHERE d.trang_thai = 'active'
     ORDER BY td.Dest_Name, d.ten_don_vi"
 )->fetch_all(MYSQLI_ASSOC);

// [Dòng 88 - 90]: Cấu hình tiêu đề trang quản trị, menu điều hướng và nạp layout bắt đầu layout-start.php.
$pageTitle = 'Chỉnh sửa người dùng - Admin';
$adminNav = 'users';
require __DIR__ . '/includes/layout-start.php';
?>

            <style>
                .admin-container { max-width: 700px; margin: 0 auto; }
    .form-group { margin-bottom: 20px; }
    .form-label { display: block; font-weight: 600; margin-bottom: 8px; }
                .form-input, .form-select { width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: var(--radius-sm); font-size: 14px; }
            </style>

            <div class="admin-container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <h1>Chỉnh Sửa Người Dùng</h1>
        <a href="users.php" style="color: var(--primary); text-decoration: none;">← Quay lại</a>
    </div>

    <div style="background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 30px;">
        <?php if ($error): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: var(--radius); margin-bottom: 20px;">
                <?= $error ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div style="background: #d4edda; color: #155724; padding: 15px; border-radius: var(--radius); margin-bottom: 20px;">
                ✓ <?= $success ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label class="form-label">Họ Tên *</label>
                <input type="text" name="ho_ten" class="form-input" value="<?= sanitize($user['Cu_Name']) ?>" required>
            </div>

            <div class="form-group">
                <label class="form-label">Email (Không thể chỉnh sửa)</label>
                <input type="email" class="form-input" value="<?= sanitize($user['Cu_Email']) ?>" disabled style="background: var(--bg);">
            </div>

            <div class="form-group">
                <label class="form-label">Số Điện Thoại *</label>
                <input type="tel" name="phone" class="form-input" value="<?= sanitize($user['Cu_Phone']) ?>" required>
            </div>

            <div class="form-group">
                <label class="form-label">Địa Chỉ</label>
                <input type="text" name="dia_chi" class="form-input" value="<?= sanitize($user['Cu_Address'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label class="form-label">Vai trò *</label>
                <select name="role" id="userRoleSelect" class="form-select" required>
                    <option value="customer" <?= ($user['role'] ?? '') === 'customer' ? 'selected' : '' ?>>Khách hàng</option>
                    <option value="admin" <?= ($user['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
                    <option value="nha_xe" <?= ($user['role'] ?? '') === 'nha_xe' ? 'selected' : '' ?>>Chủ nhà xe</option>
                    <option value="doi_tac" <?= ($user['role'] ?? '') === 'doi_tac' ? 'selected' : '' ?>>Đối tác địa điểm</option>
                    <option value="dieu_phoi" <?= ($user['role'] ?? '') === 'dieu_phoi' ? 'selected' : '' ?>>Nhân viên điều phối</option>
                </select>
            </div>

            <div class="form-group" id="wrapLinkedNha" style="display:none;">
                <label class="form-label">Gán nhà xe *</label>
                <select name="linked_nha_xe_id" id="linkedNhaSelect" class="form-select">
                    <option value="0">— Chọn nhà xe —</option>
                    <?php foreach ($nha_opts as $nx): ?>
                        <option value="<?= (int) $nx['id'] ?>" <?= (int) ($user['linked_nha_xe_id'] ?? 0) === (int) $nx['id'] ? 'selected' : '' ?>><?= sanitize($nx['ten_nha_xe']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group" id="wrapLinkedDoiTac" style="display:none;">
                <label class="form-label">Gán đối tác địa điểm *</label>
                <select name="linked_doi_tac_id" id="linkedDtSelect" class="form-select">
                    <option value="0">— Chọn đơn vị —</option>
                    <?php foreach ($dt_opts as $d): ?>
                        <option value="<?= (int) $d['id'] ?>" <?= (int) ($user['linked_doi_tac_id'] ?? 0) === (int) $d['id'] ? 'selected' : '' ?>>
                            <?= sanitize(trim(($d['Dest_Name'] ?? '') . ' — ' . ($d['ten_don_vi'] ?? ''))) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <script>
            (function () {
                var sel = document.getElementById('userRoleSelect');
                var wN = document.getElementById('wrapLinkedNha');
                var wD = document.getElementById('wrapLinkedDoiTac');
                var sN = document.getElementById('linkedNhaSelect');
                var sD = document.getElementById('linkedDtSelect');
                function sync() {
                    var v = sel ? sel.value : '';
                    if (wN) wN.style.display = v === 'nha_xe' ? 'block' : 'none';
                    if (wD) wD.style.display = v === 'doi_tac' ? 'block' : 'none';
                    if (sN) sN.required = v === 'nha_xe';
                    if (sD) sD.required = v === 'doi_tac';
                }
                if (sel) sel.addEventListener('change', sync);
                sync();
            })();
            </script>

            <div style="display: flex; gap: 10px;">
                <button type="submit" class="btn-primary" style="flex: 1; padding: 12px;">
                    Lưu Thay Đổi
                </button>
                <a href="users.php" class="btn-outline" style="flex: 1; text-align: center; padding: 12px;">
                    Hủy
                </a>
            </div>

            <hr style="margin: 30px 0; border: none; border-top: 1px solid var(--border);">

            <div style="padding: 15px; background: #f8f9fa; border-radius: var(--radius); font-size: 13px; color: var(--text-muted);">
                <p style="margin: 0 0 8px 0;"><strong>Thông tin tài khoản:</strong></p>
                <p style="margin: 0 0 5px 0;">ID: #<?= $user['Cu_ID'] ?></p>
                <p style="margin: 0 0 5px 0;">Ngày tạo: <?= date('d/m/Y H:i', strtotime($user['created_at'])) ?></p>
                <p style="margin: 0;">Trạng thái: Hoạt động</p>
            </div>
        </form>
    </div>
            </div>

<?php require __DIR__ . '/includes/layout-end.php'; ?>
