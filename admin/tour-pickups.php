<?php
require_once __DIR__ . '/../includes/config.php';

// [Dòng 4 - 6]: Kiểm tra trạng thái đăng nhập và quyền quản trị Admin.
if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/dang-nhap.php?redirect=admin/');
}

// [Dòng 8 - 12]: Khởi tạo kết nối CSDL và lấy ID của tour từ GET URL. Chuyển hướng nếu ID không hợp lệ.
$conn = getConnection();
$tour_id = (int) ($_GET['id'] ?? 0);
if ($tour_id <= 0) {
    redirect(SITE_URL . '/admin/tours.php');
}

// [Dòng 14 - 17]: Kiểm tra sự tồn tại của tour cần gán điểm tập trung trong cơ sở dữ liệu.
$tour = $conn->query("SELECT Tour_ID, ten_tour FROM tbl_tour WHERE Tour_ID = $tour_id")->fetch_assoc();
if (!$tour) {
    redirect(SITE_URL . '/admin/tours.php');
}

$error = '';
$success = '';

// [Dòng 22 - 41]: Xử lý POST để xóa điểm tập trung (nếu có delete_id) hoặc thêm mới điểm tập trung mới (nếu có ten_diem).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_id'])) {
        $did = (int) $_POST['delete_id'];
        if ($did > 0) {
            $conn->query("DELETE FROM tbl_tour_pickup_point WHERE id = $did AND tour_id = $tour_id");
            $success = 'Đã xóa điểm tập trung.';
        }
    } elseif (isset($_POST['ten_diem'])) {
        $ten = trim((string) $_POST['ten_diem']);
        $dc = trim((string) ($_POST['dia_chi'] ?? ''));
        if ($ten === '') {
            $error = 'Nhập tên điểm.';
        } else {
            $te = $conn->real_escape_string($ten);
            $de = $conn->real_escape_string($dc);
            $conn->query("INSERT INTO tbl_tour_pickup_point (tour_id, ten_diem, dia_chi, sort_order) VALUES ($tour_id, '$te', '$de', 0)");
            $success = 'Đã thêm điểm tập trung.';
        }
    }
}

// [Dòng 43]: Truy vấn danh sách toàn bộ các điểm tập trung khách chọn của tour hiện tại.
$rows = $conn->query("SELECT * FROM tbl_tour_pickup_point WHERE tour_id = $tour_id ORDER BY sort_order, id")->fetch_all(MYSQLI_ASSOC);

// [Dòng 45 - 47]: Cấu hình tiêu đề trang, menu quản trị đang chọn và nạp tệp layout bắt đầu.
$pageTitle = 'Điểm tập trung — ' . ($tour['ten_tour'] ?? '');
$adminNav = 'tours';
require __DIR__ . '/includes/layout-start.php';
?>

            <div class="admin-container" style="max-width: 720px; margin: 0 auto;">
                <a href="tour-edit.php?id=<?= $tour_id ?>" style="color:var(--primary);">← Sửa tour</a>
                <h1 style="margin:12px 0;">Điểm tập trung</h1>
                <p style="color:var(--text-muted);"><?= sanitize($tour['ten_tour']) ?></p>

                <?php if ($error): ?><div class="card" style="background:#f8d7da;color:#721c24;padding:14px;margin:16px 0;"><?= sanitize($error) ?></div><?php endif; ?>
                <?php if ($success): ?><div class="card" style="background:#d4edda;color:#155724;padding:14px;margin:16px 0;"><?= sanitize($success) ?></div><?php endif; ?>

                <div class="card" style="background:var(--white);border:1px solid var(--border);border-radius:var(--radius);padding:20px;margin:20px 0;">
                    <h2 style="font-size:16px;margin:0 0 12px;">Thêm điểm</h2>
                    <form method="post" class="form-grid" style="display:grid;gap:12px;">
                        <div>
                            <label>Tên điểm *</label>
                            <input type="text" name="ten_diem" required style="width:100%;padding:10px;border:1px solid var(--border);border-radius:8px;">
                        </div>
                        <div>
                            <label>Địa chỉ / mô tả</label>
                            <textarea name="dia_chi" rows="2" style="width:100%;padding:10px;border:1px solid var(--border);border-radius:8px;"></textarea>
                        </div>
                        <button type="submit" class="btn-primary" style="padding:10px 18px;">Thêm</button>
                    </form>
                </div>

                <div class="card" style="background:var(--white);border:1px solid var(--border);border-radius:var(--radius);padding:20px;">
                    <h2 style="font-size:16px;margin:0 0 12px;">Danh sách</h2>
                    <?php if ($rows === []): ?>
                        <p style="color:var(--text-muted);">Chưa có điểm — khách không bắt buộc chọn sau đặt.</p>
                    <?php else: ?>
                        <table style="width:100%;border-collapse:collapse;font-size:14px;">
                            <?php foreach ($rows as $r): ?>
                                <tr style="border-bottom:1px solid var(--border);">
                                    <td style="padding:10px;">
                                        <strong><?= sanitize($r['ten_diem']) ?></strong>
                                        <?php if (!empty($r['dia_chi'])): ?><br><small style="color:var(--text-muted);"><?= nl2br(sanitize($r['dia_chi'])) ?></small><?php endif; ?>
                                    </td>
                                    <td style="padding:10px;width:90px;">
                                        <form method="post" onsubmit="return confirm('Xóa điểm này?');">
                                            <input type="hidden" name="delete_id" value="<?= (int) $r['id'] ?>">
                                            <button type="submit" class="btn-outline" style="padding:6px 10px;font-size:12px;">Xóa</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </table>
                    <?php endif; ?>
                </div>
            </div>

<?php require __DIR__ . '/includes/layout-end.php';
