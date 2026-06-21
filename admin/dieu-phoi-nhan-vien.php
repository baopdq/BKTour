<?php
require_once __DIR__ . '/../includes/config.php';

// [Dòng 4 - 6]: Xác định quyền truy cập Admin. Nếu chưa đăng nhập hoặc không phải Admin, chuyển hướng sang trang đăng nhập.
if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/dang-nhap.php?redirect=admin/');
}

// [Dòng 8 - 10]: Khởi tạo kết nối CSDL và các biến thông báo lỗi hoặc thành công.
$conn = getConnection();
$error = '';
$success = '';

// [Dòng 12 - 38]: Xử lý form gửi bằng phương thức POST để thêm mới tài khoản nhân viên điều phối mới vào hệ thống (lọc dữ liệu, kiểm tra email trùng lặp và lưu trữ).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_dieu_phoi'])) {
    $ho_ten = trim((string) ($_POST['ho_ten'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $password = trim((string) ($_POST['password'] ?? ''));

    if ($ho_ten === '' || $email === '' || $phone === '' || $password === '') {
        $error = 'Vui lòng nhập đầy đủ thông tin.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email không hợp lệ.';
    } else {
        $emailEsc = $conn->real_escape_string($email);
        if ($conn->query("SELECT Cu_ID FROM tbl_customer WHERE Cu_Email = '$emailEsc' LIMIT 1")->num_rows > 0) {
            $error = 'Email đã tồn tại.';
        } else {
            $ho_e = $conn->real_escape_string($ho_ten);
            $ph_e = $conn->real_escape_string($phone);
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $now = date('Y-m-d H:i:s');
            $conn->query(
                "INSERT INTO tbl_customer (Cu_Name, Cu_Email, Cu_Phone, Cu_Password, role, linked_nha_xe_id, linked_doi_tac_id, created_at)
                 VALUES ('$ho_e', '$emailEsc', '$ph_e', '$hash', 'dieu_phoi', NULL, NULL, '$now')"
            );
            $success = $conn->affected_rows > 0 ? 'Đã tạo tài khoản điều phối.' : 'Không tạo được tài khoản.';
        }
    }
}

// [Dòng 40 - 53]: Xử lý yêu cầu chuyển đổi (toggle) trạng thái hoạt động (active/inactive) của nhân viên điều phối thông qua URL GET.
if (isset($_GET['toggle']) && isset($_GET['id'])) {
    $uid = (int) $_GET['id'];
    $u = $conn->query("SELECT Cu_ID, trang_thai FROM tbl_customer WHERE Cu_ID = $uid AND role = 'dieu_phoi' LIMIT 1")->fetch_assoc();
    if ($u) {
        $newSt = (($u['trang_thai'] ?? 'active') === 'active') ? 'inactive' : 'active';
        $stE = $conn->real_escape_string($newSt);
        $col = $conn->query("SHOW COLUMNS FROM tbl_customer LIKE 'trang_thai'");
        if ($col && $col->num_rows > 0) {
            $conn->query("UPDATE tbl_customer SET trang_thai = '$stE' WHERE Cu_ID = $uid");
        }
    }
    header('Location: dieu-phoi-nhan-vien.php');
    exit;
}

// [Dòng 55 - 62]: Kiểm tra xem cấu trúc bảng tbl_customer đã có cột trang_thai chưa. Nếu chưa thì chạy câu lệnh ALTER TABLE để thêm mới tự động.
$hasStatusCol = false;
$colChk = $conn->query("SHOW COLUMNS FROM tbl_customer LIKE 'trang_thai'");
if ($colChk && $colChk->num_rows > 0) {
    $hasStatusCol = true;
} else {
    @$conn->query("ALTER TABLE tbl_customer ADD COLUMN trang_thai varchar(20) NOT NULL DEFAULT 'active' AFTER role");
    $hasStatusCol = true;
}

// [Dòng 64 - 67]: Thực hiện truy vấn lấy danh sách toàn bộ các nhân viên có vai trò 'dieu_phoi' để hiển thị ra bảng.
$staff = $conn->query(
    "SELECT Cu_ID, Cu_Name, Cu_Email, Cu_Phone, created_at" . ($hasStatusCol ? ', trang_thai' : '') . "
     FROM tbl_customer WHERE role = 'dieu_phoi' ORDER BY created_at DESC"
)->fetch_all(MYSQLI_ASSOC);

// [Dòng 69 - 71]: Định nghĩa tiêu đề trang quản trị, thẻ đánh dấu menu điều hướng và nạp layout bắt đầu layout-start.php.
$pageTitle = 'Nhân viên điều phối';
$adminNav = 'dieu-phoi';
require __DIR__ . '/includes/layout-start.php';
?>

            <div class="admin-container" style="max-width:900px;margin:0 auto;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
                    <div>
                        <h1 style="margin:0 0 6px;">Quản lý nhân viên điều phối</h1>
                        <p style="margin:0;color:var(--text-muted);font-size:14px;">Tài khoản truy cập khu «Điều phối vận hành» — theo dõi lịch, đơn và đối soát.</p>
                    </div>
                    <a href="<?= SITE_URL ?>/portal/dieu-phoi/index.php" class="btn-outline" style="padding:10px 16px;" target="_blank" rel="noopener">Mở portal điều phối</a>
                </div>

                <?php if ($error !== ''): ?>
                    <div style="background:#f8d7da;padding:12px;border-radius:8px;margin-bottom:16px;"><?= sanitize($error) ?></div>
                <?php endif; ?>
                <?php if ($success !== ''): ?>
                    <div style="background:#d4edda;padding:12px;border-radius:8px;margin-bottom:16px;"><?= sanitize($success) ?></div>
                <?php endif; ?>

                <div style="background:var(--white);border:1px solid var(--border);border-radius:var(--radius);padding:24px;margin-bottom:28px;">
                    <h2 style="margin:0 0 16px;font-size:17px;">Thêm nhân viên</h2>
                    <form method="post">
                        <input type="hidden" name="add_dieu_phoi" value="1">
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:14px;">
                            <div>
                                <label style="display:block;font-weight:600;margin-bottom:6px;font-size:13px;">Họ tên *</label>
                                <input type="text" name="ho_ten" required style="width:100%;padding:10px;border:1px solid var(--border);border-radius:8px;">
                            </div>
                            <div>
                                <label style="display:block;font-weight:600;margin-bottom:6px;font-size:13px;">Email *</label>
                                <input type="email" name="email" required style="width:100%;padding:10px;border:1px solid var(--border);border-radius:8px;">
                            </div>
                            <div>
                                <label style="display:block;font-weight:600;margin-bottom:6px;font-size:13px;">Điện thoại *</label>
                                <input type="text" name="phone" required style="width:100%;padding:10px;border:1px solid var(--border);border-radius:8px;">
                            </div>
                            <div>
                                <label style="display:block;font-weight:600;margin-bottom:6px;font-size:13px;">Mật khẩu *</label>
                                <input type="password" name="password" required style="width:100%;padding:10px;border:1px solid var(--border);border-radius:8px;">
                            </div>
                        </div>
                        <button type="submit" class="btn-primary" style="padding:10px 20px;">Tạo tài khoản</button>
                    </form>
                </div>

                <h2 style="font-size:17px;margin-bottom:12px;">Danh sách (<?= count($staff) ?>)</h2>
                <?php if ($staff === []): ?>
                    <p style="color:var(--text-muted);">Chưa có nhân viên điều phối.</p>
                <?php else: ?>
                    <table style="width:100%;border-collapse:collapse;background:var(--white);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;font-size:14px;">
                        <tr style="background:var(--bg);text-align:left;">
                            <th style="padding:12px;">Họ tên</th>
                            <th style="padding:12px;">Email</th>
                            <th style="padding:12px;">Điện thoại</th>
                            <th style="padding:12px;">Trạng thái</th>
                            <th style="padding:12px;">Ngày tạo</th>
                            <th style="padding:12px;"></th>
                        </tr>
                        <?php foreach ($staff as $s): ?>
                            <?php $active = ($s['trang_thai'] ?? 'active') === 'active'; ?>
                            <tr style="border-top:1px solid var(--border);">
                                <td style="padding:12px;font-weight:600;"><?= sanitize($s['Cu_Name']) ?></td>
                                <td style="padding:12px;"><?= sanitize($s['Cu_Email']) ?></td>
                                <td style="padding:12px;"><?= sanitize($s['Cu_Phone']) ?></td>
                                <td style="padding:12px;">
                                    <span style="background:<?= $active ? '#d4edda' : '#f8d7da' ?>;padding:4px 10px;border-radius:12px;font-size:12px;">
                                        <?= $active ? 'Hoạt động' : 'Tạm khóa' ?>
                                    </span>
                                </td>
                                <td style="padding:12px;color:var(--text-muted);"><?= date('d/m/Y', strtotime($s['created_at'])) ?></td>
                                <td style="padding:12px;">
                                    <a href="user-edit.php?id=<?= (int) $s['Cu_ID'] ?>">Sửa</a>
                                    ·
                                    <a href="?toggle=1&id=<?= (int) $s['Cu_ID'] ?>"><?= $active ? 'Khóa' : 'Mở' ?></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                <?php endif; ?>
            </div>

<?php require __DIR__ . '/includes/layout-end.php';
