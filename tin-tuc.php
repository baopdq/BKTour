<?php
// [Dòng 1 - 4]: Nạp cấu hình hệ thống, bổ trợ xử lý hình ảnh blog và mở kết nối cơ sở dữ liệu.
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/blog_helpers.php';
$conn = getConnection();

// [Dòng 5 - 11]: Xác định trang hiện tại, giới hạn 5 bài viết trên một trang và các tham số lọc tìm kiếm (từ khóa, danh mục).
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 5;
$offset = ($page - 1) * $limit;

$keywordRaw = isset($_GET['keyword']) ? trim((string) $_GET['keyword']) : '';
$cat_id = isset($_GET['cat_id']) ? intval($_GET['cat_id']) : 0;

// [Dòng 12 - 20]: Xây dựng điều kiện lọc WHERE trong SQL dựa theo từ khóa tìm kiếm (tiêu đề/nội dung) và mã danh mục bài viết.
$where = "WHERE 1=1";
if ($keywordRaw !== '') {
    $k = $conn->real_escape_string($keywordRaw);
    $where .= " AND (b.Blog_Title LIKE '%$k%' OR b.Blog_Content LIKE '%$k%')";
}
if ($cat_id) {
    $where .= " AND b.Cat_ID = $cat_id";
}

// [Dòng 21 - 43]: Thực hiện đếm tổng số bài viết phù hợp và truy vấn lấy danh sách bài viết theo phân trang (LIMIT và OFFSET) kèm tên danh mục.
$total_posts = 0;
$posts = [];
$categories = [];
$latest_posts = [];

$count_query = "SELECT COUNT(*) as total FROM tbl_blog b $where";
$count_result = $conn->query($count_query);
if ($count_result) {
    $total_posts = (int) $count_result->fetch_assoc()['total'];

    $query = "SELECT b.*, c.Cat_Name 
              FROM tbl_blog b 
              LEFT JOIN tbl_blog_category c ON b.Cat_ID = c.Cat_ID 
              $where 
              ORDER BY b.created_at DESC 
              LIMIT $limit OFFSET $offset";
    $result = $conn->query($query);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $posts[] = $row;
        }
    }
}

// [Dòng 45 - 50]: Lấy danh sách toàn bộ danh mục tin tức hiện có để hiển thị trên thanh danh mục bên lề.
$cat_result = $conn->query("SELECT * FROM tbl_blog_category ORDER BY Cat_Name");
if ($cat_result) {
    while ($row = $cat_result->fetch_assoc()) {
        $categories[] = $row;
    }
}

// [Dòng 52 - 57]: Lấy danh sách 4 bài viết mới nhất để làm tiện ích bài mới ở sidebar.
$latest_result = $conn->query("SELECT * FROM tbl_blog ORDER BY created_at DESC LIMIT 4");
if ($latest_result) {
    while ($row = $latest_result->fetch_assoc()) {
        $latest_posts[] = $row;
    }
}

// [Dòng 59 - 66]: Tính toán tổng số trang, gán tiêu đề trang tin tức và nạp tệp header.php có đính kèm CSS phục vụ blog.
$pages = max(1, (int) ceil($total_posts / $limit));

$pageTitle = 'Tin tức du lịch';
$blogCssPath = __DIR__ . '/css/blog.css';
$blogCssVer = is_file($blogCssPath) ? (string) filemtime($blogCssPath) : '1';
$extraHead = '<link rel="stylesheet" href="' . htmlspecialchars(SITE_URL, ENT_QUOTES, 'UTF-8') . '/css/blog.css?v=' . htmlspecialchars($blogCssVer, ENT_QUOTES, 'UTF-8') . '">';
require __DIR__ . '/includes/header.php';
?>

<?php
// [Dòng 68 - 73]: Hiển thị banner (Hero Section) giới thiệu của trang tin tức cẩm nang du lịch miền Tây.
?>
<div class="blog-hero">
    <div class="container">
        <h1>Tin &amp; cẩm nang du lịch</h1>
        <p>Kinh nghiệm, mẹo hay và cập nhật hành trình khám phá Tây Nam Bộ — sông nước, văn hóa và ẩm thực bản địa.</p>
    </div>
</div>

<?php
// [Dòng 75 - 78]: Bắt đầu bố cục nội dung trang tin tức chia làm hai phần: danh sách chính (main) và thanh bên (aside).
?>
<div class="container blog-page">
    <div class="blog-layout">
        <main>
            <div class="blog-list">
                <?php
// [Dòng 79 - 118]: Vòng lặp hiển thị danh sách các bài viết tin tức phù hợp (tiêu đề, ảnh thu nhỏ, ngày đăng, tác giả, mô tả ngắn và liên kết đọc tiếp).
if (!empty($posts)): ?>
                    <?php foreach ($posts as $post): ?>
                        <?php
                        $postUrl = SITE_URL . '/chi-tiet-bai-viet.php?id=' . (int) $post['Blog_ID'];
                        $created = $post['created_at'] ?? null;
                        ?>
                        <article class="blog-card">
                            <a href="<?= htmlspecialchars($postUrl, ENT_QUOTES, 'UTF-8') ?>" class="blog-card-image">
                                <img src="<?= htmlspecialchars(blog_post_thumb_src($post['Blog_Image'] ?? null), ENT_QUOTES, 'UTF-8') ?>" alt="<?= sanitize($post['Blog_Title']) ?>">
                                <?php if ($created): ?>
                                    <div class="blog-card-date">
                                        <div class="blog-card-day"><?= date('d', strtotime($created)) ?></div>
                                        <div class="blog-card-month"><?= date('m/Y', strtotime($created)) ?></div>
                                    </div>
                                <?php endif; ?>
                            </a>
                            <div class="blog-card-body">
                                <div class="blog-card-meta">
                                    <span><i class="fas fa-user"></i> <?= sanitize($post['Author'] ?? 'Ban biên tập') ?></span>
                                    <?php if (!empty($post['Cat_ID'])): ?>
                                        <a href="<?= SITE_URL ?>/tin-tuc.php?cat_id=<?= (int) $post['Cat_ID'] ?>"><?= sanitize($post['Cat_Name'] ?? 'Chưa phân loại') ?></a>
                                    <?php
// [Dòng 120 - 133]: Hiển thị thông báo trống khi không tìm thấy bài viết nào phù hợp bộ lọc từ khóa hoặc danh mục.
else: ?>
                                        <span><?= sanitize($post['Cat_Name'] ?? 'Chưa phân loại') ?></span>
                                    <?php endif; ?>
                                </div>
                                <h2 class="blog-card-title">
                                    <a href="<?= htmlspecialchars($postUrl, ENT_QUOTES, 'UTF-8') ?>"><?= sanitize($post['Blog_Title']) ?></a>
                                </h2>
                                <div class="blog-card-excerpt">
                                    <?php
                                    $ex = blog_excerpt_text($post['Blog_Content'] ?? '', 200);
                                    echo $ex !== '' ? nl2br(htmlspecialchars($ex, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) : 'Đang cập nhật nội dung…';
                                    ?>
                                </div>
                                <a href="<?= htmlspecialchars($postUrl, ENT_QUOTES, 'UTF-8') ?>" class="blog-card-link">
                                    Đọc tiếp <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="blog-empty">
                        <h2>Chưa có bài tin tức</h2>
                        <p>
                            <?php if ($keywordRaw !== '' || $cat_id > 0): ?>
                                Không tìm thấy bài phù hợp bộ lọc. Thử tìm từ khóa khác hoặc xem tất cả bài viết.
                            <?php else: ?>
                                Hãy thêm bài trong cơ sở dữ liệu hoặc chạy file seed nếu bảng chưa có dữ liệu.
                            <?php endif; ?>
                        </p>
                        <?php if ($keywordRaw !== '' || $cat_id > 0): ?>
                            <a href="<?= SITE_URL ?>/tin-tuc.php" class="btn-outline" style="margin-top: 18px;">Xem tất cả bài viết</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php
// [Dòng 136 - 155]: Hiển thị thanh phân trang nếu tổng số trang bài viết lớn hơn 1, giữ nguyên điều kiện lọc từ khóa và danh mục.
if ($pages > 1): ?>
                <nav class="blog-pagination" aria-label="Phân trang">
                    <?php for ($i = 1; $i <= $pages; $i++):
                        $pq = ['page' => $i];
                        if ($keywordRaw !== '') {
                            $pq['keyword'] = $keywordRaw;
                        }
                        if ($cat_id > 0) {
                            $pq['cat_id'] = $cat_id;
                        }
                        $purl = SITE_URL . '/tin-tuc.php?' . http_build_query($pq);
                        ?>
                        <?php if ($i === $page): ?>
                            <span class="active"><?= $i ?></span>
                        <?php else: ?>
                            <a href="<?= htmlspecialchars($purl, ENT_QUOTES, 'UTF-8') ?>"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                </nav>
            <?php endif; ?>
        </main>

        <?php
// [Dòng 158 - 168]: Khối thanh bên (Sidebar): Chứa ô tìm kiếm bài viết nhanh bằng từ khóa.
?>
<aside class="blog-sidebar">
            <div class="blog-widget">
                <h3 class="blog-widget-title">Tìm bài đọc</h3>
                <form class="blog-search-form" action="<?= SITE_URL ?>/tin-tuc.php" method="GET">
                    <?php if ($cat_id > 0): ?>
                        <input type="hidden" name="cat_id" value="<?= $cat_id ?>">
                    <?php endif; ?>
                    <input type="search" name="keyword" placeholder="Nhập từ khóa…" value="<?= htmlspecialchars($keywordRaw, ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit" aria-label="Tìm kiếm"><i class="fas fa-search"></i></button>
                </form>
            </div>

            <div class="blog-widget">
                <?php
// [Dòng 170 - 184]: Khối danh sách danh mục tin tức hỗ trợ bấm để lọc nhanh theo danh mục bài viết.
?>
<h3 class="blog-widget-title">Danh mục</h3>
                <div class="blog-cat-list">
                    <a href="<?= SITE_URL ?>/tin-tuc.php" class="<?= $cat_id === 0 ? 'active' : '' ?>">Tất cả</a>
                    <?php if (!empty($categories)): ?>
                        <?php foreach ($categories as $cat): ?>
                            <a href="<?= SITE_URL ?>/tin-tuc.php?cat_id=<?= (int) $cat['Cat_ID'] ?>" class="<?= $cat_id === (int) $cat['Cat_ID'] ? 'active' : '' ?>">
                                <?= sanitize($cat['Cat_Name']) ?>
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <span style="font-size: 14px; color: var(--text-muted);">Chưa có danh mục.</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="blog-widget">
                <?php
// [Dòng 186 - 208]: Khối tiện ích hiển thị danh sách tiêu đề và ảnh đại diện thu nhỏ của 4 bài viết mới nhất trên hệ thống.
?>
<h3 class="blog-widget-title">Bài mới nhất</h3>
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
                        <span style="font-size: 14px; color: var(--text-muted);">Chưa có bài mới.</span>
                    <?php endif; ?>
                </div>
            </div>
        </aside>
    </div>
</div>

<?php // [Dòng 212 - 213]: Nhúng footer kết thúc giao diện và ngắt kết nối cơ sở dữ liệu.
require __DIR__ . '/includes/footer.php'; $conn->close(); ?>
