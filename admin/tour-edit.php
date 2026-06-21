<?php
require_once __DIR__ . '/../includes/config.php';

// [Dòng 4 - 6]: Kiểm tra trạng thái đăng nhập và quyền Admin của người dùng.
if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/dang-nhap.php?redirect=admin/');
}

// [Dòng 8 - 15]: Khởi tạo kết nối CSDL và lấy ID của tour từ URL. Nếu ID không hợp lệ, chuyển hướng sang danh sách tour.
$conn = getConnection();
$tour_id = (int) ($_GET['id'] ?? 0);
$error = '';
$success = '';

if (!$tour_id) {
    redirect(SITE_URL . '/admin/tours.php');
}

// [Dòng 17 - 20]: Truy vấn thông tin chi tiết của tour. Chuyển hướng nếu không tìm thấy tour.
$tour = $conn->query("SELECT * FROM tbl_tour WHERE Tour_ID = $tour_id")->fetch_assoc();
if (!$tour) {
    redirect(SITE_URL . '/admin/tours.php');
}

// [Dòng 22 - 28]: Phân tích chuỗi thời gian của tour để tìm số ngày chạy thực tế (ví dụ: "3 ngày" -> 3).
$tourDays = 1;
foreach (['thoi_gian', 'Duration'] as $col) {
    if (!empty($tour[$col]) && preg_match('/(\d+)/', (string) $tour[$col], $m)) {
        $tourDays = (int) $m[1];
        break;
    }
}

// [Dòng 30 - 33]: Lấy danh sách các danh mục, điểm đến và các hình ảnh phụ hiện có của tour này.
$categories = $conn->query('SELECT * FROM tbl_tour_category ORDER BY Cat_Name')->fetch_all(MYSQLI_ASSOC);
$destinations = $conn->query('SELECT * FROM tbl_destination ORDER BY Dest_Name')->fetch_all(MYSQLI_ASSOC);
$tourGallery = getTourGallery($conn, $tour_id);

// [Dòng 34 - 126]: Xử lý POST lưu thông tin chỉnh sửa của tour (các thông số cơ bản, tỷ lệ phần trăm phân chia doanh thu, xóa ảnh cũ được chọn và upload thêm ảnh phụ mới).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ten_tour = trim($_POST['ten_tour'] ?? '');
    $cat_id = (int) ($_POST['cat_id'] ?? 0);
    $dest_id = (int) ($_POST['dest_id'] ?? 0);
    $xuat_phat_id = (int) ($_POST['xuat_phat_dest_id'] ?? 0);
    $coc_pt = (float) ($_POST['coc_phan_tram'] ?? 60);
    $pct_w = (float) ($_POST['pct_chia_web'] ?? 10);
    $pct_h = (float) ($_POST['pct_chia_hdv'] ?? 15);
    $pct_n = (float) ($_POST['pct_chia_nha_xe'] ?? 50);
    $pct_d = (float) ($_POST['pct_chia_doi_tac'] ?? 25);
    $price_adult = (float) ($_POST['price_adult'] ?? 0);
    $price_child = (float) ($_POST['price_child'] ?? 0);
    $thoigian = (int) ($_POST['thoigian'] ?? 0);
    $mo_ta = (string) ($_POST['mo_ta'] ?? '');
    $lich_trinh = (string) ($_POST['lich_trinh'] ?? '');

    $deleteImageIds = $_POST['delete_images'] ?? [];
    if (!is_array($deleteImageIds)) {
        $deleteImageIds = [];
    }

    if ($ten_tour === '' || $cat_id <= 0 || $price_adult <= 0 || $thoigian <= 0) {
        $error = 'Vui lòng điền đầy đủ thông tin bắt buộc';
    } else {
        $ten_esc = $conn->real_escape_string($ten_tour);
        $mo_esc = $conn->real_escape_string($mo_ta);
        $it_esc = $conn->real_escape_string($lich_trinh);
        $dur_label = $thoigian . ' ngày';
        $dur_esc = $conn->real_escape_string($dur_label);
        $dest_sql = $dest_id > 0 ? (string) $dest_id : 'NULL';
        $xp_sql = $xuat_phat_id > 0 ? (string) $xuat_phat_id : 'NULL';
        $coc_pt = max(0, min(100, $coc_pt));
        $pct_w = max(0, $pct_w);
        $pct_h = max(0, $pct_h);
        $pct_n = max(0, $pct_n);
        $pct_d = max(0, $pct_d);

        $update = "UPDATE tbl_tour SET
                   ten_tour = '$ten_esc',
                   Cat_ID = $cat_id,
                   Dest_ID = $dest_sql,
                   xuat_phat_dest_id = $xp_sql,
                   coc_phan_tram = $coc_pt,
                   pct_chia_web = $pct_w,
                   pct_chia_hdv = $pct_h,
                   pct_chia_nha_xe = $pct_n,
                   pct_chia_doi_tac = $pct_d,
                   Price_Adult = $price_adult,
                   Price_Child = $price_child,
                   thoi_gian = '$dur_esc',
                   Duration = '$dur_esc',
                   Description = '$mo_esc',
                   mo_ta = '$mo_esc',
                   itinerary = '$it_esc'
                   WHERE Tour_ID = $tour_id";

        if ($conn->query($update)) {
            $removedCount = 0;
            foreach ($deleteImageIds as $imgId) {
                if (deleteTourGalleryImage($conn, $tour_id, (int) $imgId)) {
                    $removedCount++;
                }
            }

            $uploadResult = saveTourGalleryUploads($conn, $tour_id, $_FILES['tour_images'] ?? []);

            $newCover = $conn->query("SELECT image_path FROM tbl_tour_images WHERE tour_id = $tour_id ORDER BY sort_order ASC, id ASC LIMIT 1")->fetch_assoc();
            if ($newCover && !empty($newCover['image_path'])) {
                $coverPath = $conn->real_escape_string((string) $newCover['image_path']);
                $conn->query("UPDATE tbl_tour SET Tour_Image = '$coverPath' WHERE Tour_ID = $tour_id");
            }

            $success = 'Cập nhật tour thành công!';
            if ($removedCount > 0 || $uploadResult['saved'] > 0) {
                $success .= ' Đã xóa ' . $removedCount . ' ảnh, thêm ' . $uploadResult['saved'] . ' ảnh.';
            }
            if (!empty($uploadResult['errors'])) {
                $error = implode(' ', $uploadResult['errors']);
            }
            $tour = $conn->query("SELECT * FROM tbl_tour WHERE Tour_ID = $tour_id")->fetch_assoc();
            $tourGallery = getTourGallery($conn, $tour_id);
            $tourDays = 1;
            foreach (['thoi_gian', 'Duration'] as $col) {
                if (!empty($tour[$col]) && preg_match('/(\d+)/', (string) $tour[$col], $m)) {
                    $tourDays = (int) $m[1];
                    break;
                }
            }
        } else {
            $error = 'Lỗi: ' . $conn->error;
        }
    }
}

$mo_raw = (string) ($tour['mo_ta'] ?? '');
$it_raw = (string) ($tour['itinerary'] ?? '');

// [Dòng 131 - 133]: Thiết lập tiêu đề trang, đánh dấu menu và gọi tệp bắt đầu bố cục giao diện quản trị.
$pageTitle = 'Chỉnh sửa tour - Admin';
$adminNav = 'tours';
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
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; flex-wrap: wrap; gap: 12px;">
                    <h1 style="margin: 0;">Chỉnh sửa tour</h1>
                    <div style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
                        <a href="tour-schedules.php?id=<?= $tour_id ?>" class="btn-outline" style="padding: 8px 14px; font-size: 14px;">Lịch khởi hành &amp; xe</a>
                        <a href="tour-pickups.php?id=<?= $tour_id ?>" class="btn-outline" style="padding: 8px 14px; font-size: 14px;">Điểm tập trung</a>
                        <a href="tour-weekly-slots.php?id=<?= $tour_id ?>" class="btn-outline" style="padding: 8px 14px; font-size: 14px;">Lịch tuần</a>
                        <a href="tours.php" style="color: var(--primary); text-decoration: none;">← Quay lại</a>
                    </div>
                </div>

                <div style="background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 30px;">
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

                    <form method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label class="form-label">Tên tour *</label>
                            <input type="text" name="ten_tour" class="form-input" value="<?= sanitize($tour['ten_tour']) ?>" required>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                            <div class="form-group">
                                <label class="form-label">Danh mục *</label>
                                <select name="cat_id" class="form-select" required>
                                    <option value="">-- Chọn danh mục --</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= (int) $cat['Cat_ID'] ?>" <?= (int) $cat['Cat_ID'] === (int) $tour['Cat_ID'] ? 'selected' : '' ?>>
                                            <?= sanitize($cat['Cat_Name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Điểm đến</label>
                                <select name="dest_id" class="form-select">
                                    <option value="">-- Chọn điểm đến --</option>
                                    <?php foreach ($destinations as $dest): ?>
                                        <option value="<?= (int) $dest['Dest_ID'] ?>" <?= (int) ($tour['Dest_ID'] ?? 0) === (int) $dest['Dest_ID'] ? 'selected' : '' ?>>
                                            <?= sanitize($dest['Dest_Name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Điểm xuất phát (lọc danh sách tour)</label>
                            <select name="xuat_phat_dest_id" class="form-select">
                                <option value="">— Chưa gán —</option>
                                <?php foreach ($destinations as $dest): ?>
                                    <option value="<?= (int) $dest['Dest_ID'] ?>" <?= (int) ($tour['xuat_phat_dest_id'] ?? 0) === (int) $dest['Dest_ID'] ? 'selected' : '' ?>>
                                        <?= sanitize($dest['Dest_Name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 12px; margin-bottom: 20px;">
                            <div class="form-group">
                                <label class="form-label">% Cọc tour</label>
                                <input type="number" name="coc_phan_tram" class="form-input" step="1" min="0" max="100" value="<?= htmlspecialchars((string) ($tour['coc_phan_tram'] ?? 60), ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">% Web</label>
                                <input type="number" name="pct_chia_web" class="form-input" step="0.1" min="0" value="<?= htmlspecialchars((string) ($tour['pct_chia_web'] ?? 10), ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">% HDV</label>
                                <input type="number" name="pct_chia_hdv" class="form-input" step="0.1" min="0" value="<?= htmlspecialchars((string) ($tour['pct_chia_hdv'] ?? 15), ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">% Nhà xe</label>
                                <input type="number" name="pct_chia_nha_xe" class="form-input" step="0.1" min="0" value="<?= htmlspecialchars((string) ($tour['pct_chia_nha_xe'] ?? 50), ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">% Đối tác</label>
                                <input type="number" name="pct_chia_doi_tac" class="form-input" step="0.1" min="0" value="<?= htmlspecialchars((string) ($tour['pct_chia_doi_tac'] ?? 25), ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                        </div>
                        <p style="font-size:13px;color:var(--text-muted);margin:-8px 0 20px;">Tỷ lệ chia doanh thu (sau khi admin đánh dấu đơn «Hoàn thành»); tổng nên ~100%.</p>

                        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                            <div class="form-group">
                                <label class="form-label">Giá người lớn (VNĐ) *</label>
                                <input type="number" name="price_adult" class="form-input" value="<?= htmlspecialchars((string) $tour['Price_Adult'], ENT_QUOTES, 'UTF-8') ?>" min="0" step="1000" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Giá trẻ em (VNĐ)</label>
                                <input type="number" name="price_child" class="form-input" value="<?= htmlspecialchars((string) ($tour['Price_Child'] ?? 0), ENT_QUOTES, 'UTF-8') ?>" min="0" step="1000">
                            </div>

                            <div class="form-group">
                                <label class="form-label">Thời gian (ngày) *</label>
                                <input type="number" name="thoigian" class="form-input" value="<?= (int) $tourDays ?>" min="1" max="30" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Mô tả</label>
                            <textarea name="mo_ta" class="form-textarea" rows="6"><?= htmlspecialchars($mo_raw, ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Lịch trình</label>
                            <textarea name="lich_trinh" class="form-textarea" rows="6"><?= htmlspecialchars($it_raw, ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Ảnh hiện tại</label>
                            <?php if (!empty($tourGallery)): ?>
                                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 12px;">
                                    <?php foreach ($tourGallery as $img): ?>
                                        <label style="display: block; border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 8px; cursor: pointer;">
                                            <img src="<?= SITE_URL . '/' . sanitize($img['image_path']) ?>" alt="" style="width: 100%; height: 90px; object-fit: cover; border-radius: 6px;">
                                            <span style="display: block; margin-top: 8px; font-size: 12px; color: #b02a37;">
                                                <input type="checkbox" name="delete_images[]" value="<?= (int) $img['id'] ?>"> Xóa ảnh này
                                            </span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p style="color: var(--text-muted);">Chưa có ảnh phụ cho tour này.</p>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Thêm ảnh mới (chọn nhiều ảnh)</label>
                            <input type="file" name="tour_images[]" class="form-input" accept="image/*" multiple>
                        </div>

                        <div style="display: flex; gap: 10px;">
                            <button type="submit" class="btn-primary" style="flex: 1; padding: 12px;">
                                Lưu thay đổi
                            </button>
                            <a href="tours.php" class="btn-outline" style="flex: 1; text-align: center; padding: 12px;">
                                Hủy
                            </a>
                        </div>
                    </form>
                </div>
            </div>

<?php require __DIR__ . '/includes/layout-end.php'; ?>
