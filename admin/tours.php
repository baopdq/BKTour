<?php require_once __DIR__ . '/../includes/config.php';

// [Dòng 3 - 5]: Kiểm tra đăng nhập và quyền truy cập Admin của người dùng.
if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/dang-nhap.php?redirect=admin/');
}

// [Dòng 7 - 8]: Khởi tạo kết nối CSDL và kiểm tra xem bảng tbl_tour_images đã tồn tại chưa.
$conn = getConnection();
ensureTourImagesTable($conn);

// [Dòng 10 - 16]: Xử lý yêu cầu xóa (ẩn) tour bằng cách cập nhật cột trang_thai thành 'inactive'.
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $tour_id = intval($_GET['id']);
    $conn->query("UPDATE tbl_tour SET trang_thai = 'inactive' WHERE Tour_ID = $tour_id");
    header("Location: tours.php");
    exit();
}

// [Dòng 18 - 23]: Lọc danh sách tour theo từ khóa tìm kiếm (tên tour, mô tả).
$keyword_raw = trim($_GET['keyword'] ?? '');
$where = 'WHERE 1=1';
if ($keyword_raw !== '') {
    $k = $conn->real_escape_string($keyword_raw);
    $where .= " AND (t.ten_tour LIKE '%$k%' OR t.mo_ta LIKE '%$k%' OR t.Description LIKE '%$k%')";
}

// [Dòng 25 - 30]: Thiết lập phân trang (số trang hiện tại, giới hạn mỗi trang, offset) và đếm tổng số bản ghi.
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$total = $conn->query("SELECT COUNT(*) c FROM tbl_tour t $where")->fetch_assoc()['c'];
$pages = ceil($total / $limit);

// [Dòng 32 - 53]: Thực hiện câu truy vấn lấy thông tin tour liên kết với danh mục, lấy ảnh bìa phụ đầu tiên trong thư viện ảnh và tổng số lượng ảnh phụ của mỗi tour.
$tours = $conn->query("SELECT t.*, tc.Cat_Name,
                              cover.image_path AS gallery_cover,
                              COALESCE(cnt.total_images, 0) AS total_images
                       FROM tbl_tour t
                       LEFT JOIN tbl_tour_category tc ON t.Cat_ID = tc.Cat_ID
                       LEFT JOIN (
                           SELECT x.tour_id, x.image_path
                           FROM tbl_tour_images x
                           INNER JOIN (
                               SELECT tour_id, MIN(id) AS min_id
                               FROM tbl_tour_images
                               GROUP BY tour_id
                           ) fm ON fm.tour_id = x.tour_id AND fm.min_id = x.id
                       ) cover ON cover.tour_id = t.Tour_ID
                       LEFT JOIN (
                           SELECT tour_id, COUNT(*) AS total_images
                           FROM tbl_tour_images
                           GROUP BY tour_id
                       ) cnt ON cnt.tour_id = t.Tour_ID
                       $where
                       ORDER BY t.created_at DESC
                       LIMIT $limit OFFSET $offset")->fetch_all(MYSQLI_ASSOC);

// [Dòng 55 - 57]: Thiết lập tiêu đề trang quản trị, menu điều hướng và nạp tệp layout bắt đầu layout-start.php.
$pageTitle = 'Quản lý tour - Admin';
$adminNav = 'tours';
require __DIR__ . '/includes/layout-start.php';
?>

            <style>
                .admin-container { max-width: 1200px; margin: 0 auto; }
    .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
    .table-wrapper { background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); overflow: hidden; }
    table { width: 100%; border-collapse: collapse; }
    th, td { padding: 15px; text-align: left; border-bottom: 1px solid var(--border); }
    th { background: var(--bg); font-weight: 600; }
    tr:hover { background: #f9f9f9; }
            </style>

            <div class="admin-container">
    <div class="page-header">
        <h1>Quản Lý Tour</h1>
        <a href="tour-add.php" class="btn-primary" style="padding: 10px 20px;">➕ Thêm Tour Mới</a>
    </div>

    <!-- Tìm kiếm -->
    <div style="margin-bottom: 30px;">
        <form method="GET" style="display: flex; gap: 10px;">
            <input type="text" name="keyword" value="<?= htmlspecialchars($keyword_raw, ENT_QUOTES, 'UTF-8') ?>" placeholder="Tìm kiếm tour..." 
                   style="flex: 1; padding: 10px; border: 1px solid var(--border); border-radius: var(--radius-sm);">
            <button type="submit" class="btn-primary" style="padding: 10px 20px;">Tìm</button>
        </form>
    </div>

    <!-- Bảng tour -->
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Tour</th>
                    <th>Danh Mục</th>
                    <th>Giá (Người Lớn)</th>
                    <th>Trạng Thái</th>
                    <th>Ngày Tạo</th>
                    <th style="text-align: center;">Hành Động</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tours as $tour): ?>
                    <tr>
                        <td>
                            <?php $thumb = getTourDisplayImage($tour); ?>
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <img src="<?= SITE_URL . '/' . sanitize($thumb) ?>" alt="" style="width: 64px; height: 48px; object-fit: cover; border-radius: 8px;">
                                <div>
                                    <strong><?= sanitize($tour['ten_tour']) ?></strong>
                                    <br>
                                    <small style="color: var(--text-muted);">ID: <?= $tour['Tour_ID'] ?> · <?= (int) $tour['total_images'] ?> ảnh</small>
                                </div>
                            </div>
                        </td>
                        <td><?= sanitize($tour['Cat_Name'] ?? '—') ?></td>
                        <td><?= formatPrice($tour['Price_Adult']) ?></td>
                        <td>
                            <span style="background: <?= $tour['trang_thai'] === 'active' ? '#d4edda' : '#f8d7da' ?>; color: <?= $tour['trang_thai'] === 'active' ? '#155724' : '#721c24' ?>; padding: 4px 8px; border-radius: 4px; font-size: 12px;">
                                <?= $tour['trang_thai'] === 'active' ? 'Hoạt động' : 'Ẩn' ?>
                            </span>
                        </td>
                        <td><?= date('d/m/Y', strtotime($tour['created_at'])) ?></td>
                        <td style="text-align: center;">
                            <a href="tour-edit.php?id=<?= $tour['Tour_ID'] ?>" style="color: var(--primary); margin-right: 10px; font-size: 14px;">Sửa</a>
                            <a href="tour-schedules.php?id=<?= $tour['Tour_ID'] ?>" style="color: var(--primary); margin-right: 10px; font-size: 14px;">Lịch &amp; xe</a>
                            <a href="?action=delete&id=<?= $tour['Tour_ID'] ?>" onclick="return confirm('Bạn chắc chắn?')" style="color: #dc3545; font-size: 14px;">Xóa</a>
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
