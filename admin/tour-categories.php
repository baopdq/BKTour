<?php
require_once __DIR__ . '/../includes/config.php';

// [Dòng 4 - 6]: Kiểm tra quyền Admin. Nếu chưa đăng nhập hoặc không phải Admin, chuyển hướng sang trang đăng nhập.
if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/dang-nhap.php?redirect=admin/');
}

// [Dòng 8]: Khởi tạo kết nối tới cơ sở dữ liệu.
$conn = getConnection();

/**
 * [Dòng 10 - 33]: Định nghĩa hàm tạo slug từ tên danh mục. Kiểm tra trong CSDL để đảm bảo tính duy nhất bằng cách tự động nối thêm số thứ tự.
 */
function admin_make_category_slug(mysqli $conn, string $name): string
{
    $base = mb_strtolower(trim($name), 'UTF-8');
    $slug = preg_replace('/[^\p{L}\p{N}]+/u', '-', $base);
    $slug = trim((string) $slug, '-');
    if ($slug === '') {
        $slug = 'danh-muc';
    }
    $orig = $slug;
    $n = 0;
    while (true) {
        $safe = $conn->real_escape_string($slug);
        $r = $conn->query("SELECT Cat_ID FROM tbl_tour_category WHERE Cat_Slug = '$safe' LIMIT 1");
        if (!$r || $r->num_rows === 0) {
            break;
        }
        $n++;
        $slug = $orig . '-' . $n;
    }
    return $slug;
}

// [Dòng 35 - 44]: Xử lý POST yêu cầu thêm danh mục mới và chuyển hướng về lại trang ban đầu.
if (isset($_GET['action']) && $_GET['action'] === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $cat_name = trim($_POST['cat_name'] ?? '');
    if ($cat_name !== '') {
        $nameEsc = $conn->real_escape_string($cat_name);
        $slug = $conn->real_escape_string(admin_make_category_slug($conn, $cat_name));
        $conn->query("INSERT INTO tbl_tour_category (Cat_Name, Cat_Slug) VALUES ('$nameEsc', '$slug')");
    }
    header('Location: tour-categories.php');
    exit();
}

// [Dòng 46 - 53]: Xử lý GET yêu cầu xóa danh mục thông qua ID truyền lên và chuyển hướng.
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $cat_id = (int) $_GET['id'];
    if ($cat_id > 0) {
        $conn->query("DELETE FROM tbl_tour_category WHERE Cat_ID = $cat_id");
    }
    header('Location: tour-categories.php');
    exit();
}

// [Dòng 55 - 61]: Xử lý GET hiển thị form sửa danh mục. Truy vấn dữ liệu hiện tại của danh mục cần sửa.
$editCategory = null;
if (isset($_GET['edit']) && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $editId = (int) $_GET['edit'];
    if ($editId > 0) {
        $editCategory = $conn->query("SELECT * FROM tbl_tour_category WHERE Cat_ID = $editId LIMIT 1")->fetch_assoc();
    }
}

// [Dòng 63 - 73]: Xử lý POST lưu thông tin danh mục sau khi chỉnh sửa.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_id'])) {
    $editId = (int) $_POST['edit_id'];
    $cat_name = trim($_POST['cat_name'] ?? '');
    if ($editId > 0 && $cat_name !== '') {
        $nameEsc = $conn->real_escape_string($cat_name);
        $slug = $conn->real_escape_string(admin_make_category_slug($conn, $cat_name));
        $conn->query("UPDATE tbl_tour_category SET Cat_Name = '$nameEsc', Cat_Slug = '$slug' WHERE Cat_ID = $editId");
    }
    header('Location: tour-categories.php');
    exit();
}

// [Dòng 75]: Truy vấn danh sách toàn bộ danh mục sắp xếp theo thứ tự bảng chữ cái của tên danh mục.
$categories = $conn->query('SELECT * FROM tbl_tour_category ORDER BY Cat_Name')->fetch_all(MYSQLI_ASSOC);

// [Dòng 77 - 79]: Thiết lập tiêu đề trang quản trị, thẻ menu điều hướng và nạp layout bắt đầu layout-start.php.
$pageTitle = 'Quản lý danh mục - Admin';
$adminNav = 'categories';
require __DIR__ . '/includes/layout-start.php';
?>

            <style>
                .admin-container { max-width: 900px; margin: 0 auto; }
            </style>

            <div class="admin-container">
                <h1 style="margin-bottom: 24px;">Quản lý danh mục tour</h1>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
                    <div style="background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 25px;">
                        <h2 style="margin-bottom: 20px; font-size: 18px;"><?= $editCategory ? 'Sửa danh mục' : 'Thêm danh mục mới' ?></h2>

                        <form method="POST" action="<?= $editCategory ? 'tour-categories.php' : '?action=add' ?>">
                            <?php if ($editCategory): ?>
                                <input type="hidden" name="edit_id" value="<?= (int) $editCategory['Cat_ID'] ?>">
                            <?php endif; ?>
                            <div style="margin-bottom: 15px;">
                                <label style="display: block; font-weight: 600; margin-bottom: 8px;">Tên danh mục *</label>
                                <input type="text" name="cat_name" required
                                       value="<?= sanitize($editCategory['Cat_Name'] ?? '') ?>"
                                       style="width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: var(--radius-sm);">
                            </div>
                            <button type="submit" class="btn-primary" style="width: 100%; padding: 12px;">
                                <?= $editCategory ? 'Lưu danh mục' : 'Thêm danh mục' ?>
                            </button>
                            <?php if ($editCategory): ?>
                                <a href="tour-categories.php" class="btn-outline" style="display:inline-block; width:100%; margin-top:12px; padding: 12px; text-align:center;">Hủy sửa</a>
                            <?php endif; ?>
                        </form>
                    </div>

                    <div style="background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 25px;">
                        <h2 style="margin-bottom: 20px; font-size: 18px;">Danh sách danh mục</h2>

                        <div style="max-height: 400px; overflow-y: auto;">
                            <?php if (count($categories) > 0): ?>
                                <table style="width: 100%;">
                                    <tbody>
                                        <?php foreach ($categories as $cat): ?>
                                            <tr style="border-bottom: 1px solid var(--border);">
                                                <td style="padding: 12px 0;">
                                                    <strong><?= sanitize($cat['Cat_Name']) ?></strong>
                                                    <br><small style="color: var(--text-muted);"><?= sanitize($cat['Cat_Slug']) ?></small>
                                                </td>
                                                <td style="padding: 12px 0; text-align: right;">
                                                    <a href="?action=delete&id=<?= (int) $cat['Cat_ID'] ?>"
                                                       onclick="return confirm('Xóa danh mục? Tour liên quan sẽ được gỡ liên kết danh mục (Cat_ID = NULL).')"
                                                       style="color: #dc3545; font-size: 13px;">Xóa</a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php else: ?>
                                <p style="color: var(--text-muted); text-align: center; padding: 20px 0;">
                                    Chưa có danh mục nào
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

<?php require __DIR__ . '/includes/layout-end.php'; ?>
