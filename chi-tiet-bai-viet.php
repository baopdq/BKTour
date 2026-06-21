<?php
// [Dòng 2 - 7]: Nạp tệp cấu hình hệ thống, helper bài viết blog, kết nối cơ sở dữ liệu và kiểm tra tham số định danh bài viết ('id') đầu vào.
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/blog_helpers.php';
$conn = getConnection();

if (!isset($_GET['id']) || !(int)$_GET['id']) {
    redirect(SITE_URL . '/tin-tuc.php');
}

// [Dòng 9 - 23]: Truy vấn thông tin chi tiết bài viết (tiêu đề, nội dung, tác giả, ảnh bìa) từ bảng `tbl_blog` kết hợp thông tin danh mục tương ứng. Chuyển hướng nếu bài viết không tồn tại.
$id = intval($_GET['id']);
$post = null;
$cat_name = '';

$q = "SELECT b.*, c.Cat_Name FROM tbl_blog b 
      LEFT JOIN tbl_blog_category c ON b.Cat_ID = c.Cat_ID 
      WHERE b.Blog_ID = $id";
$r = @$conn->query($q);

if ($r && $r->num_rows) {
    $post = $r->fetch_assoc();
    $cat_name = $post['Cat_Name'] ?? '';
} else {
    redirect(SITE_URL . '/tin-tuc.php');
}

// [Dòng 25 - 31]: Lấy danh sách toàn bộ danh mục bài viết từ cơ sở dữ liệu để hiển thị trên thanh bên (sidebar).
$categories = [];
$cat_result = $conn->query("SELECT * FROM tbl_blog_category ORDER BY Cat_Name");
if ($cat_result) {
    while ($row = $cat_result->fetch_assoc()) {
        $categories[] = $row;
    }
}

// [Dòng 33 - 41]: Truy vấn danh sách tối đa 4 bài viết mới nhất (ngoại trừ bài viết hiện tại) để hiển thị trong khu vực bài viết liên quan.
$latest_posts = [];
$latest_result = $conn->query(
    "SELECT * FROM tbl_blog WHERE Blog_ID != $id ORDER BY created_at DESC LIMIT 4"
);
if ($latest_result) {
    while ($row = $latest_result->fetch_assoc()) {
        $latest_posts[] = $row;
    }
}

// [Dòng 43 - 47]: Cập nhật tiêu đề trang bằng tiêu đề bài viết, lấy thời gian sửa file CSS để tránh cache trình duyệt, và nạp phần header.
$pageTitle = sanitize($post['Blog_Title']);
$blogCssPath = __DIR__ . '/css/blog.css';
$blogCssVer = is_file($blogCssPath) ? (string) filemtime($blogCssPath) : '1';
$extraHead = '<link rel="stylesheet" href="' . htmlspecialchars(SITE_URL, ENT_QUOTES, 'UTF-8') . '/css/blog.css?v=' . htmlspecialchars($blogCssVer, ENT_QUOTES, 'UTF-8') . '">';
require __DIR__ . '/includes/header.php';
?>

<!-- [Dòng 50 - 61]: Khối giao diện chính (Hero) đầu trang hiển thị tên bài viết, ngày đăng tin, người viết bài và tên danh mục. -->
<div class="blog-hero">
    <div class="container">
        <h1><?= sanitize($post['Blog_Title']) ?></h1>
        <p>
            <?= date('d/m/Y', strtotime($post['created_at'])) ?>
            · <?= sanitize($post['Author'] ?? 'Ban biên tập') ?>
            <?php if ($cat_name): ?>
                · <?= sanitize($cat_name) ?>
            <?php endif; ?>
        </p>
    </div>
</div>

<!-- [Dòng 63 - 115]: Khối bố cục nội dung chính bao gồm cột bên trái hiển thị bài viết đầy đủ (ảnh, nội dung văn bản) và cột bên phải hiển thị thanh bên (danh mục và danh sách tin liên quan). -->
<div class="container post-page">
    <div class="post-layout">
        <!-- Cột hiển thị nội dung chi tiết bài viết (ảnh bìa, tiêu đề phụ và nội dung chi tiết dạng xuống dòng tự động). -->
        <article class="post-article">
            <a class="post-back" href="<?= SITE_URL ?>/tin-tuc.php"><i class="fas fa-arrow-left"></i> Quay lại tin tức</a>
            <div class="post-meta">
                <span><i class="far fa-calendar"></i> <?= date('d/m/Y', strtotime($post['created_at'])) ?></span>
                <span><i class="far fa-user"></i> <?= sanitize($post['Author'] ?? 'Ban biên tập') ?></span>
                <?php if ($cat_name): ?>
                    <a href="<?= SITE_URL ?>/tin-tuc.php?cat_id=<?= (int) $post['Cat_ID'] ?>"><i class="far fa-folder"></i> <?= sanitize($cat_name) ?></a>
                <?php endif; ?>
            </div>
            <img class="post-hero-img" src="<?= htmlspecialchars(blog_post_thumb_src($post['Blog_Image'] ?? null), ENT_QUOTES, 'UTF-8') ?>" alt="<?= sanitize($post['Blog_Title']) ?>">
            <div class="post-body"><?= nl2br(sanitize($post['Blog_Content'])) ?></div>
        </article>

        <!-- Sidebar bên phải hiển thị danh mục bài viết hiện có và danh sách các bài viết mới đăng tải. -->
        <aside class="blog-sidebar">
            <div class="blog-widget">
                <h3 class="blog-widget-title">Danh mục</h3>
                <div class="blog-cat-list">
                    <a href="<?= SITE_URL ?>/tin-tuc.php">Tất cả</a>
                    <?php foreach ($categories as $cat): ?>
                        <a href="<?= SITE_URL ?>/tin-tuc.php?cat_id=<?= (int) $cat['Cat_ID'] ?>" class="<?= (int) $post['Cat_ID'] === (int) $cat['Cat_ID'] ? 'active' : '' ?>">
                            <?= sanitize($cat['Cat_Name']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="blog-widget">
                <h3 class="blog-widget-title">Bài liên quan</h3>
                <div class="blog-latest-list">
                    <?php if (!empty($latest_posts)): ?>
                        <?php foreach ($latest_posts as $lpost): ?>
                            <div class="blog-latest-item">
                                <a href="<?= SITE_URL ?>/chi-tiet-bai-viet.php?id=<?= (int) $lpost['Blog_ID'] ?>">
                                    <img src="<?= htmlspecialchars(blog_post_thumb_src($lpost['Blog_Image'] ?? null, 'images/blog_1.jpg'), ENT_QUOTES, 'UTF-8') ?>" alt="<?= sanitize($lpost['Blog_Title']) ?>">
                                </a>
                                <div>
                                    <div class="blog-latest-title">
                                        <a href="<?= SITE_URL ?>/chi-tiet-bai-viet.php?id=<?= (int) $lpost['Blog_ID'] ?>"><?= sanitize($lpost['Blog_Title']) ?></a>
                                    </div>
                                    <div class="blog-latest-meta"><?= date('d/m/Y', strtotime($lpost['created_at'])) ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <span style="font-size: 14px; color: var(--text-muted);">Chưa có bài khác.</span>
                    <?php endif; ?>
                </div>
            </div>
        </aside>
    </div>
</div>

<?php
// [Dòng 117 - 117]: Nạp tệp footer hệ thống và đóng kết nối cơ sở dữ liệu MySQL đang hoạt động.
require __DIR__ . '/includes/footer.php';
$conn->close();
?>

