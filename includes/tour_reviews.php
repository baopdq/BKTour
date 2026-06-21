<?php
/**
 * Đánh giá tour, lượt quản lý, hiển thị sao & bình luận.
 */
declare(strict_types=1);

// [Dòng 7 - 15]: Hàm tour_reviews_schema_ensure kiểm tra và tự động khởi tạo cột luot_quản lý trong bảng tbl_tour để thống kê số lượt xem.
function tour_reviews_schema_ensure(mysqli $conn): void
{
    if (!function_exists('tour_business_tb_col_exists')) {
        return;
    }
    if (!tour_business_tb_col_exists($conn, 'tbl_tour', 'luot_quản lý')) {
        @$conn->query('ALTER TABLE `tbl_tour` ADD COLUMN `luot_quản lý` int(11) NOT NULL DEFAULT 0 AFTER `rating`');
    }
}

// [Dòng 18 - 37]: Hàm tour_increment_view thực hiện cộng thêm 1 lượt xem cho tour khi người dùng truy cập lần đầu trong phiên làm việc.
function tour_increment_view(mysqli $conn, int $tourId): int
{
    tour_reviews_schema_ensure($conn);
    $tourId = (int) $tourId;
    if ($tourId <= 0) {
        return 0;
    }

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $sessionKey = 'tour_viewed_' . $tourId;
    if (empty($_SESSION[$sessionKey])) {
        $_SESSION[$sessionKey] = 1;
        $conn->query("UPDATE tbl_tour SET luot_quản lý = COALESCE(luot_quản lý, 0) + 1 WHERE Tour_ID = $tourId");
    }

    $row = $conn->query("SELECT COALESCE(luot_quản lý, 0) AS v FROM tbl_tour WHERE Tour_ID = $tourId LIMIT 1")->fetch_assoc();
    return (int) ($row['v'] ?? 0);
}

// [Dòng 39 - 48]: Hàm tour_format_view_count định dạng số lượng lượt xem thô thành chuỗi rút gọn có hậu tố k (nghìn) hoặc tr (triệu) cho thẩm mỹ.
function tour_format_view_count(int $n): string
{
    if ($n >= 1000000) {
        return round($n / 1000000, 1) . 'tr';
    }
    if ($n >= 1000) {
        return round($n / 1000, 1) . 'k';
    }
    return (string) $n;
}

// [Dòng 51 - 80]: Hàm tour_review_stats tính toán điểm đánh giá trung bình, số lượt đánh giá và tỷ lệ phân phối từ 1-5 sao của một tour.
function tour_review_stats(mysqli $conn, int $tourId): array
{
    $tourId = (int) $tourId;
    $dist = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
    $count = 0;
    $avg = 0.0;

    $r = $conn->query(
        "SELECT sao, COUNT(*) c FROM tbl_tour_review WHERE Tour_ID = $tourId GROUP BY sao"
    );
    if ($r) {
        while ($row = $r->fetch_assoc()) {
            $s = (int) $row['sao'];
            $c = (int) $row['c'];
            if ($s >= 1 && $s <= 5) {
                $dist[$s] = $c;
                $count += $c;
                $avg += $s * $c;
            }
        }
    }
    if ($count > 0) {
        $avg = round($avg / $count, 1);
    } else {
        $t = $conn->query("SELECT rating FROM tbl_tour WHERE Tour_ID = $tourId LIMIT 1")->fetch_assoc();
        $avg = round((float) ($t['rating'] ?? 0), 1);
    }

    return ['avg' => $avg, 'count' => $count, 'distribution' => $dist];
}

// [Dòng 83 - 104]: Hàm tour_review_mask_name che bớt tên lót của khách hàng gửi đánh giá (ví dụ: Nguyễn Văn A thành Nguyễn V. A.) nhằm bảo mật thông tin cá nhân.
function tour_review_mask_name(string $fullName): string
{
    $fullName = trim($fullName);
    if ($fullName === '') {
        return 'Khách hàng';
    }
    $parts = preg_split('/\s+/u', $fullName) ?: [];
    if (count($parts) <= 1) {
        return $fullName;
    }
    $last = array_pop($parts);
    $masked = [];
    foreach ($parts as $p) {
        if (function_exists('mb_substr')) {
            $masked[] = mb_substr($p, 0, 1, 'UTF-8') . '.';
        } else {
            $masked[] = substr($p, 0, 1) . '.';
        }
    }
    $masked[] = $last;
    return implode(' ', $masked);
}

// [Dòng 106 - 125]: Hàm tour_render_stars kết xuất mã HTML biểu diễn số sao vàng tương ứng với điểm đánh giá đầu vào.
function tour_render_stars(float $rating, string $size = 'md'): string
{
    $rating = max(0.0, min(5.0, $rating));
    $full = (int) floor($rating);
    $half = ($rating - $full) >= 0.5 ? 1 : 0;
    $empty = 5 - $full - $half;
    $cls = $size === 'lg' ? 'tour-stars tour-stars-lg' : ($size === 'sm' ? 'tour-stars tour-stars-sm' : 'tour-stars');
    $html = '<span class="' . $cls . '" aria-label="' . htmlspecialchars(number_format($rating, 1), ENT_QUOTES, 'UTF-8') . ' trên 5 sao">';
    for ($i = 0; $i < $full; $i++) {
        $html .= '<i class="fas fa-star"></i>';
    }
    if ($half) {
        $html .= '<i class="fas fa-star-half-alt"></i>';
    }
    for ($i = 0; $i < $empty; $i++) {
        $html .= '<i class="far fa-star"></i>';
    }
    $html .= '</span>';
    return $html;
}

// [Dòng 128 - 142]: Hàm tour_review_list truy vấn danh sách bình luận đánh giá của một tour, hỗ trợ phân trang giới hạn/bù trừ.
function tour_review_list(mysqli $conn, int $tourId, int $limit = 20, int $offset = 0): array
{
    $tourId = (int) $tourId;
    $limit = max(1, min(50, $limit));
    $offset = max(0, $offset);
    $r = $conn->query(
        "SELECT r.id, r.sao, r.noi_dung, r.created_at, r.B_ID, c.Cu_Name
         FROM tbl_tour_review r
         JOIN tbl_customer c ON r.Cu_ID = c.Cu_ID
         WHERE r.Tour_ID = $tourId
         ORDER BY r.created_at DESC
         LIMIT $limit OFFSET $offset"
    );
    return $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
}

// [Dòng 145 - 164]: Hàm tour_eligible_review_bookings kiểm tra xem khách hàng có đơn hàng tour nào đã kết thúc mà chưa gửi đánh giá hay không để hiển thị nút viết đánh giá.
function tour_eligible_review_bookings(mysqli $conn, int $tourId, int $userId): array
{
    $tourId = (int) $tourId;
    $userId = (int) $userId;
    if ($tourId <= 0 || $userId <= 0) {
        return [];
    }
    $r = $conn->query(
        "SELECT b.B_ID, b.ma_don, lk.ngay_khai_hanh
         FROM tbl_booking b
         LEFT JOIN tbl_departure_schedule lk ON b.schedule_id = lk.id
         WHERE b.Tour_ID = $tourId
           AND b.Cu_ID = $userId
           AND b.trang_thai_don = 'completed'
           AND NOT EXISTS (SELECT 1 FROM tbl_tour_review rv WHERE rv.B_ID = b.B_ID)
           AND (lk.ngay_khai_hanh IS NULL OR lk.ngay_khai_hanh <= CURDATE())
         ORDER BY lk.ngay_khai_hanh DESC, b.B_ID DESC"
    );
    return $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
}

// [Dòng 167 - 216]: Hàm tour_review_submit xử lý dữ liệu biểu mẫu đánh giá của khách hàng gửi lên, lưu cơ sở dữ liệu và tự động tính toán lại điểm rating trung bình của tour.
function tour_review_submit(mysqli $conn, int $bookingId, int $userId, int $sao, string $noiDung)
{
    $bookingId = (int) $bookingId;
    $userId = (int) $userId;
    $sao = (int) $sao;
    $noiDung = trim($noiDung);

    if ($sao < 1 || $sao > 5) {
        return 'Vui lòng chọn từ 1 đến 5 sao.';
    }
    $len = function_exists('mb_strlen') ? mb_strlen($noiDung) : strlen($noiDung);
    if ($len > 2000) {
        return 'Bình luận tối đa 2000 ký tự.';
    }

    $b = $conn->query(
        "SELECT b.B_ID, b.Tour_ID, b.Cu_ID, b.trang_thai_don, lk.ngay_khai_hanh
         FROM tbl_booking b
         LEFT JOIN tbl_departure_schedule lk ON b.schedule_id = lk.id
         WHERE b.B_ID = $bookingId AND b.Cu_ID = $userId LIMIT 1"
    )->fetch_assoc();

    if (!$b) {
        return 'Không tìm thấy đơn đặt tour của bạn.';
    }
    if (($b['trang_thai_don'] ?? '') !== 'completed') {
        return 'Chỉ đánh giá được sau khi tour đã hoàn thành.';
    }
    $ngay = $b['ngay_khai_hanh'] ?? null;
    if ($ngay && strtotime((string) $ngay) > strtotime('today')) {
        return 'Tour chưa đến ngày khởi hành.';
    }

    $ex = $conn->query("SELECT id FROM tbl_tour_review WHERE B_ID = $bookingId LIMIT 1");
    if ($ex && $ex->num_rows > 0) {
        return 'Bạn đã đánh giá đơn này rồi.';
    }

    $tid = (int) $b['Tour_ID'];
    $ndE = $conn->real_escape_string($noiDung);
    $ndSql = $noiDung === '' ? 'NULL' : "'$ndE'";
    $ok = $conn->query(
        "INSERT INTO tbl_tour_review (B_ID, Tour_ID, Cu_ID, sao, noi_dung) VALUES ($bookingId, $tid, $userId, $sao, $ndSql)"
    );
    if (!$ok) {
        return 'Không lưu được đánh giá. Vui lòng thử lại.';
    }
    tour_update_avg_rating($conn, $tid);
    return true;
}
