<?php require_once __DIR__ . '/../includes/config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/dang-nhap.php?redirect=admin/');
}

$conn = getConnection();
$error = '';
$success = '';

// Thêm người dùng
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $ho_ten = trim($_POST['ho_ten'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = trim($_POST['password'] ?? '');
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

    if ($ho_ten === '' || $email === '' || $phone === '' || $password === '') {
        $error = 'Vui lòng nhập đầy đủ họ tên, email, điện thoại và mật khẩu.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email không hợp lệ.';
    } elseif ($role === 'nha_xe' && $linked_nha <= 0) {
        $error = 'Vui lòng chọn nhà xe cho vai trò này.';
    } elseif ($role === 'doi_tac' && $linked_dt <= 0) {
        $error = 'Vui lòng chọn đối tác địa điểm cho vai trò này.';
    } else {
        $emailEsc = $conn->real_escape_string($email);
        $check = $conn->query("SELECT Cu_ID FROM tblcustomer WHERE Cu_Email = '$emailEsc' LIMIT 1");
        if ($check && $check->num_rows > 0) {
            $error = 'Email đã tồn tại, vui lòng dùng email khác.';
        } else {
            if ($linked_nha > 0) {
                $ok = $conn->query("SELECT id FROM nha_xe WHERE id = $linked_nha AND trang_thai = 'active' LIMIT 1");
                if (!$ok || $ok->num_rows === 0) {
                    $linked_nha = 0;
                }
            }
            if ($linked_dt > 0) {
                $ok2 = $conn->query("SELECT id FROM doi_tac_diem_den WHERE id = $linked_dt AND trang_thai = 'active' LIMIT 1");
                if (!$ok2 || $ok2->num_rows === 0) {
                    $linked_dt = 0;
                }
            }
            if ($role === 'nha_xe' && $linked_nha <= 0) {
                $error = 'Nhà xe đã chọn không hợp lệ.';
            } elseif ($role === 'doi_tac' && $linked_dt <= 0) {
                $error = 'Đối tác đã chọn không hợp lệ.';
            } else {
                $ho_ten_e = $conn->real_escape_string($ho_ten);
                $phone_e = $conn->real_escape_string($phone);
                $role_e = $conn->real_escape_string($role);
                $pwd_hash = password_hash($password, PASSWORD_DEFAULT);
                $lnx = $linked_nha > 0 ? (string) $linked_nha : 'NULL';
                $ldt = $linked_dt > 0 ? (string) $linked_dt : 'NULL';
                $now = date('Y-m-d H:i:s');
                $conn->query("INSERT INTO tblcustomer (Cu_Name, Cu_Email, Cu_Phone, Cu_Password, role, linked_nha_xe_id, linked_doi_tac_id, created_at) VALUES ('$ho_ten_e', '$emailEsc', '$phone_e', '$pwd_hash', '$role_e', $lnx, $ldt, '$now')");
                if ($conn->affected_rows > 0) {
                    $success = 'Đã thêm người dùng mới.';
                } else {
                    $error = 'Không thêm được người dùng. Vui lòng thử lại.';
                }
            }
        }
    }
}

// Xóa người dùng
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $user_id = intval($_GET['id']);
    if ($user_id != $_SESSION['user_id']) { // Không xóa chính mình
        $conn->query("DELETE FROM tblcustomer WHERE Cu_ID = $user_id");
    }
    header("Location: users.php");
    exit();
}

$keyword_raw = trim($_GET['keyword'] ?? '');
$where = 'WHERE 1=1';
if ($keyword_raw !== '') {
    $k = $conn->real_escape_string($keyword_raw);
    $where .= " AND (u.Cu_Name LIKE '%$k%' OR u.Cu_Email LIKE '%$k%' OR u.Cu_Phone LIKE '%$k%')";
}

$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$total = $conn->query("SELECT COUNT(*) c FROM tblcustomer u $where")->fetch_assoc()['c'];
$pages = ceil($total / $limit);

$users = $conn->query("SELECT u.* FROM tblcustomer u $where ORDER BY u.created_at DESC LIMIT $limit OFFSET $offset")->fetch_all(MYSQLI_ASSOC);

$nha_opts = $conn->query("SELECT id, ten_nha_xe FROM nha_xe WHERE trang_thai = 'active' ORDER BY ten_nha_xe")->fetch_all(MYSQLI_ASSOC);
$dt_opts = $conn->query(
    "SELECT d.id, d.ten_don_vi, td.Dest_Name
     FROM doi_tac_diem_den d
     LEFT JOIN tbldestination td ON d.dest_id = td.Dest_ID
     WHERE d.trang_thai = 'active'
     ORDER BY td.Dest_Name, d.ten_don_vi"
)->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Quản lý người dùng - Admin';
$adminNav = 'users';
require __DIR__ . '/includes/layout-start.php';
?>

            <style>
                .admin-container { max-width: 1200px; margin: 0 auto; }
            </style>

            <div class="admin-container">
    <h1 style="margin-bottom: 30px;">Quản Lý Người Dùng</h1>
    <?php if ($error): ?>
        <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: var(--radius); margin-bottom: 20px;">
            <?= sanitize($error) ?>
        </div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div style="background: #d4edda; color: #155724; padding: 15px; border-radius: var(--radius); margin-bottom: 20px;">
            <?= sanitize($success) ?>
        </div>
    <?php endif; ?>

    <div style="background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 25px; margin-bottom: 30px;">
        <h2 style="margin-top:0;margin-bottom:20px; font-size: 20px;">Thêm người dùng mới</h2>
        <form method="POST">
            <input type="hidden" name="add_user" value="1">
            <div style="display:grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; margin-bottom: 16px;">
                <div>
                    <label style="display:block; font-weight:600; margin-bottom:6px;">Họ tên *</label>
                    <input type="text" name="ho_ten" required style="width:100%; padding:12px; border:1px solid var(--border); border-radius:var(--radius-sm);" />
                </div>
                <div>
                    <label style="display:block; font-weight:600; margin-bottom:6px;">Email *</label>
                    <input type="email" name="email" required style="width:100%; padding:12px; border:1px solid var(--border); border-radius:var(--radius-sm);" />
                </div>
                <div>
                    <label style="display:block; font-weight:600; margin-bottom:6px;">Số điện thoại *</label>
                    <input type="text" name="phone" required style="width:100%; padding:12px; border:1px solid var(--border); border-radius:var(--radius-sm);" />
                </div>
                <div>
                    <label style="display:block; font-weight:600; margin-bottom:6px;">Mật khẩu *</label>
                    <input type="password" name="password" required style="width:100%; padding:12px; border:1px solid var(--border); border-radius:var(--radius-sm);" />
                </div>
            </div>
            <div style="display:grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; margin-bottom: 16px;">
                <div>
                    <label style="display:block; font-weight:600; margin-bottom:6px;">Vai trò</label>
                    <select id="addUserRole" name="role" style="width:100%; padding:12px; border:1px solid var(--border); border-radius:var(--radius-sm);">
                        <option value="customer">Khách hàng</option>
                        <option value="admin">Admin</option>
                        <option value="nha_xe">Chủ nhà xe</option>
                        <option value="doi_tac">Đối tác</option>
                    </select>
                </div>
                <div></div>
            </div>
            <div id="linkedFields" style="display:grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px;">
                <div id="linkedNhaField" style="display:none;">
                    <label style="display:block; font-weight:600; margin-bottom:6px;">Gán nhà xe *</label>
                    <select name="linked_nha_xe_id" style="width:100%; padding:12px; border:1px solid var(--border); border-radius:var(--radius-sm);">
                        <option value="0">— Chọn nhà xe —</option>
                        <?php foreach ($nha_opts as $nx): ?>
                            <option value="<?= (int) $nx['id'] ?>"><?= sanitize($nx['ten_nha_xe']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div id="linkedDtField" style="display:none;">
                    <label style="display:block; font-weight:600; margin-bottom:6px;">Gán đối tác *</label>
                    <select name="linked_doi_tac_id" style="width:100%; padding:12px; border:1px solid var(--border); border-radius:var(--radius-sm);">
                        <option value="0">— Chọn đơn vị —</option>
                        <?php foreach ($dt_opts as $d): ?>
                            <option value="<?= (int) $d['id'] ?>"><?= sanitize(trim(($d['Dest_Name'] ?? '') . ' — ' . ($d['ten_don_vi'] ?? ''))) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <script>
                (function(){
                    var roleSelect = document.getElementById('addUserRole');
                    var nhaWrap = document.getElementById('linkedNhaField');
                    var dtWrap = document.getElementById('linkedDtField');
                    function sync() {
                        var v = roleSelect.value;
                        nhaWrap.style.display = v === 'nha_xe' ? 'block' : 'none';
                        dtWrap.style.display = v === 'doi_tac' ? 'block' : 'none';
                    }
                    roleSelect.addEventListener('change', sync);
                    sync();
                })();
            </script>
            <div style="display:flex; gap:10px; margin-top:20px;">
                <button type="submit" class="btn-primary" style="padding: 12px 20px;">Thêm người dùng</button>
            </div>
        </form>
    </div>

    <!-- Tìm kiếm -->
    <div style="margin-bottom: 30px;">

    <!-- Tìm kiếm -->
    <div style="margin-bottom: 30px;">
        <form method="GET" style="display: flex; gap: 10px;">
            <input type="text" name="keyword" value="<?= htmlspecialchars($keyword_raw, ENT_QUOTES, 'UTF-8') ?>" placeholder="Tìm kiếm người dùng..." 
                   style="flex: 1; padding: 10px; border: 1px solid var(--border); border-radius: var(--radius-sm);">
            <button type="submit" class="btn-primary" style="padding: 10px 20px;">Tìm</button>
        </form>
    </div>

    <!-- Bảng người dùng -->
    <div style="background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); overflow: hidden;">
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="background: var(--bg); border-bottom: 1px solid var(--border);">
                    <th style="padding: 15px; text-align: left; font-weight: 600;">Họ Tên</th>
                    <th style="padding: 15px; text-align: left; font-weight: 600;">Email</th>
                    <th style="padding: 15px; text-align: left; font-weight: 600;">Số ĐT</th>
                    <th style="padding: 15px; text-align: left; font-weight: 600;">Quyền</th>
                    <th style="padding: 15px; text-align: left; font-weight: 600;">Ngày Tạo</th>
                    <th style="padding: 15px; text-align: center; font-weight: 600;">Hành Động</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr style="border-bottom: 1px solid var(--border);">
                        <td style="padding: 15px;">
                            <strong><?= sanitize($user['Cu_Name']) ?></strong>
                        </td>
                        <td style="padding: 15px; color: var(--text-muted);">
                            <?= sanitize($user['Cu_Email']) ?>
                        </td>
                        <td style="padding: 15px;">
                            <?= sanitize($user['Cu_Phone']) ?>
                        </td>
                        <td style="padding: 15px;">
                            <?php
                            $roleKey = $user['role'] ?? 'customer';
                            $roleStyles = [
                                'admin' => ['bg' => '#cfe2ff', 'fg' => '#0c63e4', 'label' => 'Admin'],
                                'customer' => ['bg' => '#d4edda', 'fg' => '#155724', 'label' => 'Khách hàng'],
                                'nha_xe' => ['bg' => '#fff3cd', 'fg' => '#856404', 'label' => 'Nhà xe'],
                                'doi_tac' => ['bg' => '#e7e3ff', 'fg' => '#5b21b6', 'label' => 'Đối tác'],
                            ];
                            $rs = $roleStyles[$roleKey] ?? $roleStyles['customer'];
                            ?>
                            <span style="background: <?= $rs['bg'] ?>; color: <?= $rs['fg'] ?>; padding: 4px 8px; border-radius: 4px; font-size: 12px;">
                                <?= htmlspecialchars($rs['label'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </td>
                        <td style="padding: 15px; color: var(--text-muted);">
                            <?= date('d/m/Y', strtotime($user['created_at'])) ?>
                        </td>
                        <td style="padding: 15px; text-align: center;">
                            <a href="user-edit.php?id=<?= $user['Cu_ID'] ?>" style="color: var(--primary); margin-right: 10px; font-size: 14px;">Sửa</a>
                            <?php if ($user['Cu_ID'] != $_SESSION['user_id']): ?>
                                <a href="?action=delete&id=<?= $user['Cu_ID'] ?>" onclick="return confirm('Bạn chắc chắn xóa?')" style="color: #dc3545; font-size: 14px;">Xóa</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Phân trang -->
    <?php if ($pages > 1): ?>
        <div style="margin-top: 30px; text-align: center;">
            <?php if ($page > 1): ?>
                <a href="?page=<?= $page - 1 ?><?= $keyword_raw !== '' ? '&keyword=' . urlencode($keyword_raw) : '' ?>" class="btn-outline" style="padding: 8px 16px;">← Trước</a>
            <?php endif; ?>
            
            <?php for ($i = 1; $i <= min($pages, 5); $i++): ?>
                <a href="?page=<?= $i ?><?= $keyword_raw !== '' ? '&keyword=' . urlencode($keyword_raw) : '' ?>" 
                   class="<?= $i === $page ? 'btn-primary' : 'btn-outline' ?>" style="padding: 8px 16px; margin: 0 5px;">
                    <?= $i ?>
                </a>
            <?php endfor; ?>
            
            <?php if ($page < $pages): ?>
                <a href="?page=<?= $page + 1 ?><?= $keyword_raw !== '' ? '&keyword=' . urlencode($keyword_raw) : '' ?>" class="btn-outline" style="padding: 8px 16px;">Tiếp →</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
            </div>

<?php require __DIR__ . '/includes/layout-end.php'; ?>
