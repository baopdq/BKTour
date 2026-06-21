<?php
// [Dòng 2 - 7]: Yêu cầu nạp file cấu hình, sơ đồ dữ liệu CSKH và kiểm tra quyền Admin đăng nhập hệ thống.
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/customer_care_schema.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/dang-nhap.php?redirect=admin/');
}

// [Dòng 9 - 15]: Khởi tạo kết nối CSDL, đảm bảo bảng dữ liệu CSKH hợp lệ, lấy và kiểm tra ID yêu cầu từ URL.
$conn = getConnection();
customer_care_schema_ensure($conn);

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    redirect(SITE_URL . '/admin/cskh.php');
}

// [Dòng 17 - 19]: Lấy danh sách các nhãn trạng thái và phân loại để hiển thị.
$statusLabels = customer_care_status_labels();
$loaiLabels = customer_care_loai_labels();
$saved = false;

// [Dòng 21 - 38]: Xử lý cập nhật thông tin CSKH (trạng thái, ghi chú nội bộ) qua yêu cầu POST. Ghi nhận thời gian và người phản hồi nếu đóng hoặc chuyển sang đã phản hồi.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cskh'])) {
    $st = (string) ($_POST['trang_thai'] ?? 'moi');
    if (!customer_care_valid_status($st)) {
        $st = 'moi';
    }
    $cs = trim((string) ($_POST['cs_ghi_chu'] ?? ''));
    $stE = $conn->real_escape_string($st);
    $csE = $conn->real_escape_string($cs);
    $uid = (int) $_SESSION['user_id'];
    $now = date('Y-m-d H:i:s');
    $phanHoiSql = in_array($st, ['da_phan_hoi', 'dong'], true)
        ? ", phan_hoi_boi = $uid, phan_hoi_luc = '$now'"
        : '';
    $conn->query(
        "UPDATE tbl_contact SET trang_thai = '$stE', cs_ghi_chu = '$csE' $phanHoiSql WHERE Contact_ID = $id"
    );
    $saved = true;
}

// [Dòng 40 - 43]: Truy vấn thông tin chi tiết yêu cầu liên hệ/CSKH hiện tại. Chuyển hướng nếu không tồn tại.
$row = $conn->query("SELECT * FROM tbl_contact WHERE Contact_ID = $id LIMIT 1")->fetch_assoc();
if (!$row) {
    redirect(SITE_URL . '/admin/cskh.php');
}

// [Dòng 45 - 48]: Thiết lập tiêu đề trang quản trị và nạp tệp giao diện bắt đầu layout-start.php.
$pageTitle = 'Chi tiết CSKH #' . $id;
$adminApp = 'main';
$adminNav = 'cskh';
require __DIR__ . '/includes/layout-start.php';
?>

            <style>.admin-container { max-width: 900px; margin: 0 auto; }</style>
            <div class="admin-container">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
                    <h1 style="margin:0;">Yêu cầu #<?= $id ?></h1>
                    <a href="cskh.php" style="color:var(--primary);">← Danh sách</a>
                </div>

                <?php if ($saved): ?>
                    <div style="background:#d4edda;color:#155724;padding:12px 16px;border-radius:8px;margin-bottom:20px;">Đã lưu.</div>
                <?php endif; ?>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;">
                    <div style="background:var(--white);border:1px solid var(--border);border-radius:var(--radius);padding:24px;">
                        <h2 style="font-size:17px;margin:0 0 16px;">Thông tin khách</h2>
                        <p style="margin:0 0 8px;"><strong>Họ tên:</strong> <?= sanitize($row['Ho_Ten']) ?></p>
                        <p style="margin:0 0 8px;"><strong>Email:</strong> <a href="mailto:<?= sanitize($row['Email']) ?>"><?= sanitize($row['Email']) ?></a></p>
                        <p style="margin:0 0 8px;"><strong>Điện thoại:</strong> <a href="tel:<?= sanitize($row['Dien_Thoai']) ?>"><?= sanitize($row['Dien_Thoai']) ?></a></p>
                        <p style="margin:0 0 8px;"><strong>Loại:</strong> <?= sanitize($loaiLabels[$row['loai'] ?? 'lien_he'] ?? $row['loai']) ?></p>
                        <p style="margin:0 0 8px;"><strong>Gửi lúc:</strong> <?= date('d/m/Y H:i', strtotime($row['Ngay_Tao'])) ?></p>
                        <?php if (!empty($row['phan_hoi_luc'])): ?>
                            <p style="margin:0;font-size:13px;color:var(--text-muted);">Phản hồi lần cuối: <?= date('d/m/Y H:i', strtotime($row['phan_hoi_luc'])) ?></p>
                        <?php endif; ?>
                    </div>

                    <div style="background:var(--white);border:1px solid var(--border);border-radius:var(--radius);padding:24px;">
                        <h2 style="font-size:17px;margin:0 0 16px;">Xử lý nội bộ</h2>
                        <form method="post">
                            <input type="hidden" name="update_cskh" value="1">
                            <div style="margin-bottom:14px;">
                                <label style="display:block;font-weight:600;margin-bottom:6px;font-size:13px;">Trạng thái</label>
                                <select name="trang_thai" style="width:100%;padding:10px;border:1px solid var(--border);border-radius:8px;">
                                    <?php foreach ($statusLabels as $code => $label): ?>
                                        <option value="<?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?>" <?= ($row['trang_thai'] ?? '') === $code ? 'selected' : '' ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div style="margin-bottom:14px;">
                                <label style="display:block;font-weight:600;margin-bottom:6px;font-size:13px;">Ghi chú CSKH (nội bộ)</label>
                                <textarea name="cs_ghi_chu" rows="4" style="width:100%;padding:10px;border:1px solid var(--border);border-radius:8px;"><?= htmlspecialchars((string) ($row['cs_ghi_chu'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                            </div>
                            <button type="submit" class="btn-primary" style="padding:10px 20px;">Lưu</button>
                        </form>
                    </div>
                </div>

                <div style="background:var(--white);border:1px solid var(--border);border-radius:var(--radius);padding:24px;margin-top:24px;">
                    <h2 style="font-size:17px;margin:0 0 12px;"><?= sanitize($row['Tieu_De']) ?></h2>
                    <div style="white-space:pre-wrap;line-height:1.65;color:var(--text);"><?= sanitize($row['Noi_Dung']) ?></div>
                </div>
            </div>

<?php
require __DIR__ . '/includes/layout-end.php';
$conn->close();
