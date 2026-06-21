<?php
require_once __DIR__ . '/../includes/config.php';

// [Dòng 4 - 6]: Kiểm tra trạng thái đăng nhập và quyền truy cập Admin của người dùng.
if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/dang-nhap.php?redirect=admin/');
}

// [Dòng 8 - 11]: Khởi tạo kết nối CSDL, các biến chứa lỗi/thành công và mã số của tour mới sau khi chèn.
$conn = getConnection();
$error = '';
$success = '';
$newTourId = 0;

// [Dòng 13 - 14]: Lấy danh sách các danh mục tour và các điểm đến để điền vào menu lựa chọn (select options).
$categories = $conn->query('SELECT * FROM tbl_tour_category ORDER BY Cat_Name')->fetch_all(MYSQLI_ASSOC);
$destinations = $conn->query('SELECT * FROM tbl_destination ORDER BY Dest_Name')->fetch_all(MYSQLI_ASSOC);

// [Dòng 16 - 57]: Xử lý yêu cầu POST gửi từ biểu mẫu thêm tour. Lưu các trường dữ liệu bắt buộc, xử lý tải lên các tệp ảnh và cập nhật ảnh đại diện (Tour_Image).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ten_tour = trim($_POST['ten_tour'] ?? '');
    $cat_id = (int) ($_POST['cat_id'] ?? 0);
    $dest_id = (int) ($_POST['dest_id'] ?? 0);
    $price_adult = (float) ($_POST['price_adult'] ?? 0);
    $price_child = (float) ($_POST['price_child'] ?? 0);
    $thoigian = (int) ($_POST['thoigian'] ?? 0);
    $mo_ta = (string) ($_POST['mo_ta'] ?? '');
    $lich_trinh = (string) ($_POST['lich_trinh'] ?? '');

    if ($ten_tour === '' || $cat_id <= 0 || $price_adult <= 0 || $thoigian <= 0) {
        $error = 'Vui lòng điền đầy đủ thông tin bắt buộc';
    } else {
        $ten_esc = $conn->real_escape_string($ten_tour);
        $mo_esc = $conn->real_escape_string($mo_ta);
        $it_esc = $conn->real_escape_string($lich_trinh);
        $thoi_gian_label = $thoigian . ' ngày';
        $dur_esc = $conn->real_escape_string($thoi_gian_label);
        $dest_sql = $dest_id > 0 ? (string) $dest_id : 'NULL';

        $insert = "INSERT INTO tbl_tour (ten_tour, Cat_ID, Dest_ID, thoi_gian, Price_Adult, Price_Child, Duration, Vehicle, Description, mo_ta, itinerary, trang_thai, created_at)
                   VALUES ('$ten_esc', $cat_id, $dest_sql, '$dur_esc', $price_adult, $price_child, '$dur_esc', '', '$mo_esc', '$mo_esc', '$it_esc', 'active', NOW())";

        if ($conn->query($insert)) {
            $newTourId = (int) $conn->insert_id;
            $uploadResult = saveTourGalleryUploads($conn, $newTourId, $_FILES['tour_images'] ?? []);
            if ($uploadResult['saved'] > 0) {
                $cover = $conn->query("SELECT image_path FROM tbl_tour_images WHERE tour_id = $newTourId ORDER BY id ASC LIMIT 1")->fetch_assoc();
                if ($cover && !empty($cover['image_path'])) {
                    $coverPath = $conn->real_escape_string((string) $cover['image_path']);
                    $conn->query("UPDATE tbl_tour SET Tour_Image = '$coverPath' WHERE Tour_ID = $newTourId");
                }
            }
            if (!empty($uploadResult['errors'])) {
                $error = implode(' ', $uploadResult['errors']);
            }
            $success = 'Thêm tour thành công!' . ($uploadResult['saved'] > 0 ? ' Đã tải ' . $uploadResult['saved'] . ' ảnh.' : '');
        } else {
            $error = 'Lỗi: ' . $conn->error;
        }
    }
}

// [Dòng 59 - 61]: Thiết lập tiêu đề trang quản trị, menu điều hướng và nạp layout bắt đầu layout-start.php.
$pageTitle = 'Thêm tour mới - Admin';
$adminNav = 'tour-add';
require __DIR__ . '/includes/layout-start.php';
?>

            <style>
                .admin-container { max-width: 800px; margin: 0 auto; }
                .form-group { margin-bottom: 20px; }
                .form-label { display: block; font-weight: 600; margin-bottom: 8px; }
                .form-input, .form-select, .form-textarea { width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: var(--radius-sm); font-size: 14px; }
                .form-textarea { resize: vertical; }
            </style>

            <div class="admin-container">
                <h1 style="margin-bottom: 30px;">Thêm tour mới</h1>

                <div style="background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 30px;">
                    <?php if ($error): ?>
                        <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: var(--radius); margin-bottom: 20px;">
                            <?= sanitize($error) ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                        <div style="background: #d4edda; color: #155724; padding: 15px; border-radius: var(--radius); margin-bottom: 20px;">
                            <?= sanitize($success) ?>
                            <?php if ($newTourId > 0): ?>
                                <p style="margin: 14px 0 0 0;">
                                    <a href="tour-schedules.php?id=<?= (int) $newTourId ?>" style="color: #155724; font-weight: 700; text-decoration: underline;">Bước tiếp: Lịch &amp; xe — chọn nhà xe, xe đủ chỗ và gửi thông báo</a>
                                </p>
                            <?php endif; ?>
                            <p style="margin: 10px 0 0 0;"><a href="tours.php" style="color: #155724; font-weight: 600; text-decoration: underline;">Quay lại danh sách tour</a></p>
                        </div>
                    <?php endif; ?>

                    <form method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label class="form-label">Tên tour *</label>
                            <input type="text" name="ten_tour" class="form-input" required>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                            <div class="form-group">
                                <label class="form-label">Danh mục *</label>
                                <select name="cat_id" class="form-select" required>
                                    <option value="">-- Chọn danh mục --</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= (int) $cat['Cat_ID'] ?>"><?= sanitize($cat['Cat_Name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Điểm đến</label>
                                <select name="dest_id" class="form-select">
                                    <option value="">-- Chọn điểm đến --</option>
                                    <?php foreach ($destinations as $dest): ?>
                                        <option value="<?= (int) $dest['Dest_ID'] ?>"><?= sanitize($dest['Dest_Name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                            <div class="form-group">
                                <label class="form-label">Giá người lớn (VNĐ) *</label>
                                <input type="number" name="price_adult" class="form-input" min="0" step="1000" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Giá trẻ em (VNĐ)</label>
                                <input type="number" name="price_child" class="form-input" min="0" step="1000">
                            </div>

                            <div class="form-group">
                                <label class="form-label">Thời gian (ngày) *</label>
                                <input type="number" name="thoigian" class="form-input" min="1" max="30" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Mô tả</label>
                            <textarea name="mo_ta" class="form-textarea" rows="6" placeholder="Mô tả chi tiết về tour..."></textarea>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Lịch trình</label>
                            <textarea name="lich_trinh" class="form-textarea" rows="6" placeholder="Chi tiết lịch trình từng ngày..."></textarea>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Ảnh tour (có thể chọn nhiều ảnh)</label>
                            <input type="file" name="tour_images[]" class="form-input" accept="image/*" multiple>
                            <small style="display: block; margin-top: 6px; color: var(--text-muted);">Định dạng hỗ trợ: JPG, PNG, WEBP, GIF.</small>
                        </div>

                        <div style="display: flex; gap: 10px;">
                            <button type="submit" class="btn-primary" style="flex: 1; padding: 12px;">
                                Thêm tour
                            </button>
                            <a href="tours.php" class="btn-outline" style="flex: 1; text-align: center; padding: 12px;">
                                Hủy
                            </a>
                        </div>
                    </form>
                </div>
            </div>

<?php require __DIR__ . '/includes/layout-end.php'; ?>
