<?php
/**
 * Trang chủ — tour theo nhóm & ảnh tỉnh (URL ngoài).
 */
declare(strict_types=1);

/** @return array<int, array{url: string, alt: string}> Ảnh tỉnh (URL ngoài — Unsplash / Wikimedia) */
// [Dòng 8 - 44]: Định nghĩa hàm home_destination_image_map trả về danh sách liên kết hình ảnh tiêu biểu của các tỉnh miền Tây dùng hiển thị ở trang chủ.
function home_destination_image_map(): array
{
    return [
        1 => [
            'url' => 'https://images.unsplash.com/photo-1572252001191-5e42aab1b32f?auto=format&fit=crop&w=800&q=80',
            'alt' => 'Cần Thơ — chợ nổi sông nước',
        ],
        2 => [
            'url' => 'https://images.unsplash.com/photo-1596543001424-992fddeee0a8?auto=format&fit=crop&w=800&q=80',
            'alt' => 'An Giang — rừng tràm',
        ],
        3 => [
            'url' => 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?auto=format&fit=crop&w=800&q=80',
            'alt' => 'Cà Mau — cực Nam',
        ],
        4 => [
            'url' => 'https://images.unsplash.com/photo-1469854523086-cc02fe5d8800?auto=format&fit=crop&w=800&q=80',
            'alt' => 'Bến Tre — miệt vườn',
        ],
        5 => [
            'url' => 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?auto=format&fit=crop&w=800&q=80',
            'alt' => 'Kiên Giang — biển đảo',
        ],
        6 => [
            'url' => 'https://images.unsplash.com/photo-1493246507136-91e8fad9978e?auto=format&fit=crop&w=800&q=80',
            'alt' => 'Đồng Tháp — đồng quê',
        ],
        7 => [
            'url' => 'https://images.unsplash.com/photo-1559592413-7cec4d0ef10b?auto=format&fit=crop&w=800&q=80',
            'alt' => 'Tiền Giang — sông nước',
        ],
        8 => [
            'url' => 'https://images.unsplash.com/photo-1501785888041-af3ef285b470?auto=format&fit=crop&w=800&q=80',
            'alt' => 'Vĩnh Long — vườn cây',
        ],
    ];
}

// [Dòng 46 - 54]: Hàm home_destination_image lấy thông tin hình ảnh của một tỉnh thành cụ thể dựa trên ID, trả về ảnh dự phòng mặc định nếu không khớp.
function home_destination_image(int $destId, string $destName): array
{
    $map = home_destination_image_map();
    if (isset($map[$destId])) {
        return $map[$destId];
    }
    $fallback = 'https://images.unsplash.com/photo-1559592413-7cec4d0ef10b?w=800&q=80';
    return ['url' => $fallback, 'alt' => $destName];
}

// [Dòng 56 - 63]: Hàm home_tour_select_sql trả về chuỗi SQL phần SELECT lấy các thông tin của tour kèm số liệu thống kê như số lượt đánh giá, số đơn đặt bán thành công.
function home_tour_select_sql(): string
{
    return "SELECT t.*, tc.Cat_Name, d.Dest_Name, xd.Dest_Name AS Xuat_Phat_Name, cover.image_path AS gallery_cover,
            COALESCE(t.luot_quản lý, 0) AS luot_quản lý,
            COALESCE(t.rating, 0) AS rating,
            (SELECT COUNT(*) FROM tbl_tour_review rv WHERE rv.Tour_ID = t.Tour_ID) AS review_count,
            (SELECT COUNT(*) FROM tbl_booking b WHERE b.Tour_ID = t.Tour_ID AND b.trang_thai_don <> 'cancelled') AS sold_count";
}

// [Dòng 65 - 79]: Hàm home_tour_from_join trả về chuỗi SQL phần JOIN các bảng liên quan như danh mục, điểm đến, ảnh đại diện và lọc trạng thái hoạt động của tour.
function home_tour_from_join(): string
{
    return " FROM tbl_tour t
            LEFT JOIN tbl_tour_category tc ON t.Cat_ID = tc.Cat_ID
            LEFT JOIN tbl_destination d ON t.Dest_ID = d.Dest_ID
            LEFT JOIN tbl_destination xd ON t.xuat_phat_dest_id = xd.Dest_ID
            LEFT JOIN (
                SELECT x.tour_id, x.image_path
                FROM tbl_tour_images x
                INNER JOIN (
                    SELECT tour_id, MIN(id) AS min_id FROM tbl_tour_images GROUP BY tour_id
                ) fm ON fm.tour_id = x.tour_id AND fm.min_id = x.id
            ) cover ON cover.tour_id = t.Tour_ID
            WHERE t.trang_thai = 'active'";
}

// [Dòng 82 - 89]: Hàm home_tours_favorite truy vấn lấy danh sách các tour được yêu thích nhất dựa trên xếp hạng sao và số lượt đánh giá/lượt xem.
function home_tours_favorite(mysqli $conn, int $limit = 6): array
{
    $limit = max(1, min(12, $limit));
    $sql = home_tour_select_sql() . home_tour_from_join()
        . " ORDER BY t.rating DESC, review_count DESC, t.luot_quản lý DESC LIMIT $limit";
    $r = $conn->query($sql);
    return $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
}

// [Dòng 92 - 99]: Hàm home_tours_bestseller truy vấn lấy danh sách các tour bán chạy nhất dựa trên số lượng đơn đặt tour đã hoàn thành.
function home_tours_bestseller(mysqli $conn, int $limit = 6): array
{
    $limit = max(1, min(12, $limit));
    $sql = home_tour_select_sql() . home_tour_from_join()
        . " ORDER BY sold_count DESC, t.luot_quản lý DESC, t.created_at DESC LIMIT $limit";
    $r = $conn->query($sql);
    return $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
}

// [Dòng 102 - 109]: Hàm home_tours_cheapest truy vấn lấy danh sách các tour có giá thấp nhất (giá người lớn > 0) để hiển thị trong mục tiết kiệm.
function home_tours_cheapest(mysqli $conn, int $limit = 6): array
{
    $limit = max(1, min(12, $limit));
    $sql = home_tour_select_sql() . home_tour_from_join()
        . " AND t.Price_Adult > 0 ORDER BY t.Price_Adult ASC, t.rating DESC LIMIT $limit";
    $r = $conn->query($sql);
    return $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
}

// [Dòng 111 - 119]: Hàm home_tour_excerpt trích xuất và cắt ngắn chuỗi giới thiệu mô tả của tour tối đa 100 ký tự.
function home_tour_excerpt(array $tour): string
{
    $raw = $tour['mo_ta'] ?? $tour['Description'] ?? '';
    $plain = strip_tags((string) $raw);
    if (function_exists('mb_substr')) {
        return mb_strlen($plain) > 100 ? mb_substr($plain, 0, 100) . '…' : $plain;
    }
    return strlen($plain) > 100 ? substr($plain, 0, 100) . '…' : $plain;
}

// [Dòng 126 - 172]: Hàm home_render_tours_grid xuất cấu trúc HTML hiển thị danh sách các thẻ tour dạng lưới kèm hình ảnh, nhãn, đánh giá sao, lượt xem và giá cả.
function home_render_tours_grid(array $tours, ?string $ribbon = null): void
{
    if ($tours === []) {
        echo '<p style="text-align:center;color:var(--text-muted);padding:24px 0;">Chưa có tour trong mục này.</p>';
        return;
    }
    echo '<div class="tours-grid">';
    foreach ($tours as $tour) {
        $displayImage = getTourDisplayImage($tour);
        $tid = (int) $tour['Tour_ID'];
        $ribbonHtml = $ribbon !== null && $ribbon !== ''
            ? '<span class="tour-ribbon">' . htmlspecialchars($ribbon, ENT_QUOTES, 'UTF-8') . '</span>'
            : '';
        $sold = (int) ($tour['sold_count'] ?? 0);
        ?>
        <article class="tour-card">
            <div class="tour-image">
                <img src="<?= htmlspecialchars($displayImage, ENT_QUOTES, 'UTF-8') ?>" alt="<?= sanitize($tour['ten_tour']) ?>" loading="lazy">
                <?= $ribbonHtml ?>
                <span class="tour-badge"><?= sanitize($tour['Cat_Name'] ?? 'Tour') ?></span>
            </div>
            <div class="tour-body">
                <div class="tour-category"><?= sanitize($tour['Dest_Name'] ?? '') ?></div>
                <h3 class="tour-title">
                    <a href="<?= SITE_URL ?>/chi-tiet-tour.php?id=<?= $tid ?>"><?= sanitize($tour['ten_tour']) ?></a>
                </h3>
                <div class="tour-card-meta">
                    <span><?= tour_render_stars((float) ($tour['rating'] ?? 0), 'sm') ?> <?= number_format((float) ($tour['rating'] ?? 0), 1) ?></span>
                    <?php if ($sold > 0): ?>
                        <span><i class="fas fa-shopping-bag"></i> <?= $sold ?> đơn</span>
                    <?php endif; ?>
                    <span><i class="fas fa-eye"></i> <?= tour_format_view_count((int) ($tour['luot_quản lý'] ?? 0)) ?></span>
                </div>
                <p style="font-size:14px;color:var(--text-muted);line-height:1.55;margin-bottom:12px;"><?= sanitize(home_tour_excerpt($tour)) ?></p>
                <div class="tour-footer">
                    <div>
                        <div class="tour-price-label">Giá từ</div>
                        <div class="tour-price"><?= formatPrice($tour['Price_Adult']) ?></div>
                    </div>
                    <a href="<?= SITE_URL ?>/chi-tiet-tour.php?id=<?= $tid ?>" class="btn-book">Chi tiết</a>
                </div>
            </div>
        </article>
        <?php
    }
    echo '</div>';
}

// [Dòng 177 - 203]: Hàm home_render_provinces_grid xuất lưới các danh mục tỉnh thành miền Tây kèm hình ảnh đại diện và số lượng tour tương ứng trong mỗi tỉnh.
function home_render_provinces_grid(array $destinations): void
{
    if ($destinations === []) {
        return;
    }
    echo '<div class="categories-grid home-provinces-grid">';
    foreach ($destinations as $dest) {
        $id = (int) $dest['Dest_ID'];
        $name = (string) ($dest['Dest_Name'] ?? '');
        $img = home_destination_image($id, $name);
        $url = htmlspecialchars($img['url'], ENT_QUOTES, 'UTF-8');
        $alt = htmlspecialchars($img['alt'], ENT_QUOTES, 'UTF-8');
        $tourCount = (int) ($dest['tour_count'] ?? 0);
        ?>
        <?php $fbImg = SITE_URL . '/images/' . (($id % 12) + 1) . '.jpg'; ?>
        <a href="<?= SITE_URL ?>/danh-sach-tour.php?keyword=<?= rawurlencode($name) ?>" class="category-card home-province-card">
            <img src="<?= $url ?>" alt="<?= $alt ?>" loading="lazy" referrerpolicy="no-referrer"
                 onerror="this.onerror=null;this.src='<?= htmlspecialchars($fbImg, ENT_QUOTES, 'UTF-8') ?>';">
            <div class="category-overlay">
                <span class="category-name"><?= sanitize($name) ?></span>
                <span class="category-count"><?= $tourCount > 0 ? $tourCount . ' tour' : 'Xem tour' ?></span>
            </div>
        </a>
        <?php
    }
    echo '</div>';
}
