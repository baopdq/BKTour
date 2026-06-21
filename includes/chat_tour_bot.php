<?php
/**
 * Chatbot tư vấn tour — truy vấn trực tiếp MySQL (không dùng LLM ngoài).
 * Nhận diện ý định đơn giản: điểm đến, xuất phát, giá, từ khóa, chào hỏi.
 */

declare(strict_types=1);

/**
 * @return array{reply: string, tours: list<array<string,mitbl_vehicled>>, search_url: string|null, intent: string}
 */
// [Dòng 12 - 182]: Định nghĩa hàm chat_tour_bot_reply nhận đầu vào tin nhắn người dùng, phân tích từ khóa điểm đến, khoảng giá, sắp xếp và truy vấn cơ sở dữ liệu để đưa ra phản hồi tư vấn tour phù hợp nhất.
function chat_tour_bot_reply(mysqli $conn, string $message): array
{
    $raw = trim($message);
    if ($raw === '') {
        return [
            'reply' => 'Bạn gõ câu hỏi hoặc mong muốn (ví dụ: tour đi Cần Thơ, giá dưới 2 triệu, tour biển…). Mình sẽ gợi ý tour trong hệ thống.',
            'tours' => [],
            'search_url' => null,
            'intent' => 'empty',
        ];
    }

    $norm = chat_tour_normalize($raw);
    $wantCheap = preg_match('/\b(re|rẻ|cheap|gia\s*re|giá\s*rẻ|tiet kiem|tiết kiệm|hop\s*túi|hợp\s*túi)\b/u', $norm) === 1;
    $wantExpensive = preg_match('/\b(dat|đắt|vip|cao cap|cao cấp|luxury)\b/u', $norm) === 1;
    $wantLongDuration = chat_tour_wants_long_duration($norm);
    $maxPrice = chat_tour_parse_max_price_vnd($raw, $norm);

    if (chat_tour_is_greeting($norm) && !$wantCheap && !$wantExpensive && !$wantLongDuration && $maxPrice === null) {
        $hasDestInMsg = false;
        foreach (chat_tour_load_destinations($conn) as $d) {
            $name = (string) ($d['Dest_Name'] ?? '');
            if ($name === '') {
                continue;
            }
            $slug = chat_tour_normalize($name);
            if ($slug !== '' && strpos($norm, $slug) !== false) {
                $hasDestInMsg = true;
                break;
            }
        }
        $kwProbe = null;
        if (preg_match('/\b(?:tour|tim|tìm|goi y|gợi ý)\s+(.{2,80})/u', $raw, $m)) {
            $kwProbe = trim($m[1]);
        }
        if (!$hasDestInMsg && ($kwProbe === null || $kwProbe === '')) {
            $dests = chat_tour_load_destinations($conn);
            $names = array_slice(array_column($dests, 'Dest_Name'), 0, 6);
            $hint = $names !== [] ? implode(', ', $names) : 'các tỉnh miền Tây';
            return [
                'reply' => "Xin chào! Mình là trợ lý tư vấn tour **" . SITE_NAME . "**. Bạn có thể hỏi theo kiểu:\n"
                    . "• *Tour đi [tên địa điểm]* — ví dụ: tour Cần Thơ, Châu Đốc\n"
                    . "• *Giá dưới X triệu / Xtr / 500k*\n"
                    . "• *Tour giá rẻ* hoặc *thời gian dài* (nhiều ngày)\n"
                    . "• Ví dụ câu đầy đủ: *Chào bạn, tôi cần tìm tour giá rẻ mà thời gian dài*\n\n"
                    . "Một số điểm đang có tour: **{$hint}**.",
                'tours' => chat_tour_fetch_suggestions($conn, [], 5),
                'search_url' => SITE_URL . PUBLIC_DANH_SACH_TOUR,
                'intent' => 'greeting',
            ];
        }
    }

    $destIds = [];
    $destConds = [];
    foreach (chat_tour_load_destinations($conn) as $d) {
        $name = (string) ($d['Dest_Name'] ?? '');
        if ($name === '') {
            continue;
        }
        $slug = chat_tour_normalize($name);
        if ($slug === '') {
            continue;
        }
        if (strpos($norm, $slug) !== false) {
            $id = (int) $d['Dest_ID'];
            $destIds[$id] = true;
            $esc = $conn->real_escape_string($name);
            $destConds[] = "(d.Dest_Name LIKE '%{$esc}%' OR xd.Dest_Name LIKE '%{$esc}%')";
        }
    }

    $keyword = null;
    if (preg_match('/\b(?:tour|tim|tìm|goi y|gợi ý)\s+(.{2,80})/u', $raw, $m)) {
        $keyword = trim($m[1]);
        if (str_contains($keyword, ' mà ')) {
            $keyword = trim(explode(' mà ', $keyword, 2)[0]);
        }
        $keyword = preg_replace('/^tour\s+/iu', '', $keyword) ?? '';
        $keyword = trim($keyword);
        $kwLen = function_exists('mb_strlen') ? mb_strlen($keyword, 'UTF-8') : strlen($keyword);
        if ($kwLen < 2) {
            $keyword = null;
        }
    }

    $where = ["t.trang_thai = 'active'"];
    if ($destConds !== []) {
        $where[] = '(' . implode(' OR ', $destConds) . ')';
    }
    if ($maxPrice !== null && $maxPrice > 0) {
        $where[] = 't.Price_Adult <= ' . (int) $maxPrice;
    }
    if ($keyword !== null && $keyword !== '') {
        $k = $conn->real_escape_string($keyword);
        $where[] = "(t.ten_tour LIKE '%{$k}%' OR t.mo_ta LIKE '%{$k}%' OR t.Description LIKE '%{$k}%')";
    }

    $orderBy = 't.rating DESC, t.Tour_ID DESC';
    $dayExpr = chat_tour_sql_days_sort_expr();
    if ($wantCheap && $wantLongDuration) {
        $orderBy = "{$dayExpr} DESC, t.Price_Adult ASC, t.rating DESC";
    } elseif ($wantLongDuration) {
        $orderBy = "{$dayExpr} DESC, t.rating DESC, t.Tour_ID DESC";
    } elseif ($wantCheap && $maxPrice === null) {
        $orderBy = 't.Price_Adult ASC, t.rating DESC';
    } elseif ($wantExpensive && $maxPrice === null) {
        $orderBy = 't.Price_Adult DESC, t.rating DESC';
    }

    $sqlWhere = implode(' AND ', $where);
    $hasFilter = $destConds !== [] || $maxPrice !== null || $keyword !== null
        || $wantCheap || $wantExpensive || $wantLongDuration;
    if (!$hasFilter) {
        $tours = chat_tour_fetch_suggestions($conn, [], 6);
        return [
            'reply' => "Mình chưa nhận ra **điểm đến**, **mức giá** hay **từ khóa** cụ thể trong câu bạn. Dưới đây là vài tour đang mở bán — bạn có thể nói rõ hơn (ví dụ: *tour Cần Thơ giá dưới 1,5 triệu*).",
            'tours' => $tours,
            'search_url' => SITE_URL . PUBLIC_DANH_SACH_TOUR,
            'intent' => 'browse',
        ];
    }

    $tours = chat_tour_run_list_query($conn, $sqlWhere, $orderBy, 8);

    $intent = 'search';
    if ($tours === []) {
        $fallback = chat_tour_fetch_suggestions($conn, [], 6);
        $reply = "Mình chưa tìm thấy tour khớp chính xác với **" . chat_tour_esc($raw) . "**. "
            . "Bạn thử thêm tên địa điểm (ví dụ Cần Thơ, An Giang) hoặc mở danh sách tour để lọc tay.";
        if ($maxPrice !== null) {
            $reply .= "\n\n(Bạn đang lọc giá tối đa khoảng **" . formatPrice((float) $maxPrice) . "**.)";
        }
        return [
            'reply' => $reply,
            'tours' => $fallback,
            'search_url' => SITE_URL . PUBLIC_DANH_SACH_TOUR . '?keyword=' . rawurlencode(
                function_exists('mb_substr') ? mb_substr($raw, 0, 80, 'UTF-8') : substr($raw, 0, 80)
            ),
            'intent' => 'no_match',
        ];
    }

    $parts = [];
    if ($destConds !== []) {
        $parts[] = 'theo điểm đến / xuất phát bạn nhắc tới';
    }
    if ($maxPrice !== null) {
        $parts[] = 'giá không quá ' . formatPrice((float) $maxPrice);
    }
    if ($keyword) {
        $parts[] = 'từ khóa «' . chat_tour_esc($keyword) . '»';
    }
    if ($wantCheap) {
        $parts[] = 'ưu tiên giá thấp';
    }
    if ($wantExpensive) {
        $parts[] = 'ưu tiên giá cao (dịch vụ cao cấp hơn)';
    }
    if ($wantLongDuration) {
        $parts[] = 'ưu tiên thời gian tour dài (ước lượng theo số ngày trong mô tả)';
    }
    $ctx = $parts !== [] ? implode(', ', $parts) : 'gợi ý phổ biến';

    return [
        'reply' => 'Dựa trên dữ liệu hiện tại, mình chọn **' . count($tours) . '** tour phù hợp (' . $ctx . "). Nhấn vào tên tour để quản lý lịch và đặt chỗ.",
        'tours' => $tours,
        'search_url' => SITE_URL . PUBLIC_DANH_SACH_TOUR,
        'intent' => $intent,
    ];
}

// [Dòng 184 - 187]: Hàm chat_tour_esc thực hiện bảo vệ văn bản bằng cách lọc chuyển đổi thực thể HTML (escape HTML).
function chat_tour_esc(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// [Dòng 189 - 194]: Hàm chat_tour_normalize chuẩn hóa chuỗi tin nhắn nhập vào về dạng chữ thường và tinh giản các khoảng trắng dư thừa.
function chat_tour_normalize(string $s): string
{
    $s = mb_strtolower($s, 'UTF-8');
    $s = preg_replace('/\s+/u', ' ', $s) ?? '';
    return trim($s);
}

// [Dòng 196 - 199]: Hàm chat_tour_is_greeting nhận diện xem thông điệp có chứa các từ khóa chào hỏi thông thường hoặc yêu cầu giúp đỡ.
function chat_tour_is_greeting(string $norm): bool
{
    return (bool) preg_match('/^(chào|xin chào|hello|hi|hey|alo|help|giúp|tro giup|chao ban|tu van|tư vấn|tu van tour|tư vấn tour)\b/u', $norm);
}

// [Dòng 202 - 210]: Hàm chat_tour_wants_long_duration sử dụng các biểu thức chính quy để đoán xem khách hàng có mong muốn tìm tour đi dài ngày/nhiều đêm.
function chat_tour_wants_long_duration(string $norm): bool
{
    return (bool) preg_match(
        '/\b(thời\s*gian\s*dài|thoi\s*gian\s*dai|tour\s*dài|tour\s*dai|'
        . 'dài\s*ngày|dai\s*ngay|nhiều\s*ngày|nhieu\s*ngay|nhiều\s*đêm|nhieu\s*dem|'
        . 'lâu\s*ngày|lau\s*ngay|lịch\s*dài|lich\s*dai|hành\s*trình\s*dài|hanh\s*trinh\s*dai)\b/u',
        $norm
    );
}

// [Dòng 213 - 216]: Hàm chat_tour_sql_days_sort_expr tạo ra biểu thức SQL để bóc tách số ngày trong chuỗi thời gian (ví dụ "3 Ngày 2 Đêm") phục vụ việc sắp xếp theo độ dài.
function chat_tour_sql_days_sort_expr(): string
{
    return 'CAST(SUBSTRING_INDEX(CONCAT(COALESCE(NULLIF(TRIM(t.Duration), \'\'), NULLIF(TRIM(t.thoi_gian), \'\'), \'0\'), \' \'), \' \', 1) AS UNSIGNED)';
}

// [Dòng 219 - 246]: Hàm chat_tour_parse_max_price_vnd xử lý trích xuất số tiền VND tối đa từ mô tả của người dùng (ví dụ: "dưới 2tr", "dưới 1.5 triệu", "500k").
function chat_tour_parse_max_price_vnd(string $raw, string $norm): ?int
{
    if (preg_match('/(?:dưới|toi da|tối đa|max|re hon|nhỏ hơn|<)\s*([\d.,\s]+)\s*(triệu|tr|trieu|k|nghìn|ngàn)?/ui', $raw, $m)) {
        $num = (float) str_replace([',', ' '], ['.', ''], $m[1]);
        $unit = mb_strtolower(trim($m[2] ?? ''), 'UTF-8');
        if ($num <= 0) {
            return null;
        }
        if ($unit === 'k' || str_contains($unit, 'nghìn') || str_contains($unit, 'ngàn')) {
            return (int) round($num * 1000);
        }
        if ($unit === '' && $num < 200) {
            // "dưới 2" không đơn vị → coi là triệu
            $unit = 'triệu';
        }
        if ($unit === 'triệu' || $unit === 'tr' || str_contains($unit, 'trieu')) {
            return (int) round($num * 1000000);
        }
        if ($num >= 100000) {
            return (int) round($num);
        }
        return (int) round($num * 1000000);
    }
    if (preg_match('/\b(\d{5,9})\b/', $norm, $m)) {
        return (int) $m[1];
    }
    return null;
}

// [Dòng 249 - 258]: Hàm chat_tour_load_destinations truy vấn tất cả danh mục điểm đến từ cơ sở dữ liệu và lưu cache trong phạm vi luồng để giảm tải truy vấn.
function chat_tour_load_destinations(mysqli $conn): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $r = $conn->query('SELECT Dest_ID, Dest_Name FROM tbl_destination ORDER BY CHAR_LENGTH(Dest_Name) DESC');
    $cache = $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
    return $cache;
}

// [Dòng 264 - 271]: Hàm chat_tour_fetch_suggestions lấy ra danh sách tour gợi ý mặc định (ưu tiên điểm đánh giá cao và mới nhất) khi người dùng không chọn điều kiện lọc.
function chat_tour_fetch_suggestions(mysqli $conn, array $extraWhere, int $limit): array
{
    $w = ["t.trang_thai = 'active'"];
    foreach ($extraWhere as $e) {
        $w[] = $e;
    }
    return chat_tour_run_list_query($conn, implode(' AND ', $w), 't.rating DESC, t.Tour_ID DESC', $limit);
}

// [Dòng 273 - 298]: Hàm chat_tour_run_list_query thực hiện câu lệnh SELECT JOIN phức tạp liên kết bảng tour, danh mục, điểm đến xuất phát và ảnh đại diện để trả về thông tin chi tiết các tour.
function chat_tour_run_list_query(mysqli $conn, string $whereSql, string $orderBy, int $limit): array
{
    $limit = max(1, min(12, $limit));
    $sql = "SELECT t.Tour_ID, t.ten_tour, t.Price_Adult, t.Price_Child, t.Duration, t.thoi_gian, t.rating, t.mo_ta,
            d.Dest_Name, tc.Cat_Name, xd.Dest_Name AS Xuat_Phat_Name, t.Tour_Image,
            cover.image_path AS gallery_cover
        FROM tbl_tour t
        JOIN tbl_tour_category tc ON t.Cat_ID = tc.Cat_ID
        LEFT JOIN tbl_destination d ON t.Dest_ID = d.Dest_ID
        LEFT JOIN tbl_destination xd ON t.xuat_phat_dest_id = xd.Dest_ID
        LEFT JOIN (
            SELECT x.tour_id, x.image_path
            FROM tbl_tour_images x
            INNER JOIN (
                SELECT tour_id, MIN(id) AS min_id FROM tbl_tour_images GROUP BY tour_id
            ) fm ON fm.tour_id = x.tour_id AND fm.min_id = x.id
        ) cover ON cover.tour_id = t.Tour_ID
        WHERE {$whereSql}
        ORDER BY {$orderBy}
        LIMIT {$limit}";
    $r = $conn->query($sql);
    if (!$r) {
        return [];
    }
    return $r->fetch_all(MYSQLI_ASSOC);
}

// [Dòng 303 - 310]: Hàm chat_tour_format_reply_html hỗ trợ chuyển đổi các ký tự định dạng markdown thô (như **, *) trong chuỗi trả về của bot thành các thẻ HTML tương ứng để hiển thị đẹp mắt.
function chat_tour_format_reply_html(string $reply): string
{
    $e = htmlspecialchars($reply, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $e = nl2br($e);
    $e = preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $e) ?? $e;
    $e = preg_replace('/\*(.+?)\*/u', '<em>$1</em>', $e) ?? $e;
    return $e;
}
