<?php
declare(strict_types=1);

// [Dòng 4 - 9]: Khai báo không xuất HTML, nạp các tệp cấu hình dự án và thư viện xử lý chatbot. Thiết lập header trả về dữ liệu định dạng JSON tiếng Việt và chỉ thị X-Robots-Tag không lập chỉ mục tìm kiếm.
define('NO_HTML_CONTENT_TYPE', true);
require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/chat_tour_bot.php';

header('Content-Type: application/json; charset=UTF-8');
header('X-Robots-Tag: noindex');

// [Dòng 11 - 15]: Kiểm tra phương thức yêu cầu HTTP gửi đến. Chỉ cho phép phương thức POST, nếu không phải thì phản hồi lỗi HTTP 405 (Method Not Allowed) và dừng kịch bản.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

// [Dòng 17 - 24]: Phân tích dữ liệu gửi đến (hỗ trợ cả JSON raw body từ php://input hoặc POST form thông thường) để lấy nội dung tin nhắn của người dùng.
$rawBody = (string) file_get_contents('php://input');
$json = $rawBody !== '' ? json_decode($rawBody, true) : null;
$message = '';
if (is_array($json) && isset($json['message'])) {
    $message = (string) $json['message'];
} else {
    $message = (string) ($_POST['message'] ?? '');
}

// [Dòng 26 - 30]: Cắt bỏ khoảng trắng thừa của tin nhắn và kiểm tra độ dài. Nếu tin nhắn vượt quá 2000 ký tự tiếng Việt, thực hiện cắt ngắn tin nhắn để đảm bảo hiệu năng xử lý của chatbot.
$message = trim($message);
$mlen = function_exists('mb_strlen') ? mb_strlen($message, 'UTF-8') : strlen($message);
if ($mlen > 2000) {
    $message = function_exists('mb_substr') ? mb_substr($message, 0, 2000, 'UTF-8') : substr($message, 0, 2000);
}

// [Dòng 32 - 34]: Thiết lập kết nối cơ sở dữ liệu, gửi câu hỏi đến hàm xử lý chat_tour_bot_reply để nhận phản hồi và danh sách tour gợi ý, sau đó ngắt kết nối cơ sở dữ liệu.
$conn = getConnection();
$out = chat_tour_bot_reply($conn, $message);
$conn->close();

// [Dòng 36 - 53]: Duyệt qua danh sách các tour do chatbot tìm thấy, chuẩn hóa dữ liệu đầu ra gồm tên tour, giá tiền định dạng, địa điểm xuất phát/đến, đánh giá trung bình, ảnh hiển thị và tạo liên kết chi tiết đầy đủ.
$toursOut = [];
foreach ($out['tours'] as $row) {
    $img = getTourDisplayImage($row);
    $toursOut[] = [
        'id' => (int) ($row['Tour_ID'] ?? 0),
        'title' => (string) ($row['ten_tour'] ?? ''),
        'price_label' => formatPrice($row['Price_Adult'] ?? 0),
        'dest' => (string) ($row['Dest_Name'] ?? ''),
        'xuat_phat' => (string) ($row['Xuat_Phat_Name'] ?? ''),
        'rating' => (float) ($row['rating'] ?? 0),
        'cat' => (string) ($row['Cat_Name'] ?? ''),
        'image' => $img,
        'url' => rtrim(SITE_URL, '/') . PUBLIC_CHI_TIET_TOUR . '?id=' . (int) ($row['Tour_ID'] ?? 0),
        'duration_label' => trim(trim((string) ($row['Duration'] ?? '')) !== ''
            ? (string) $row['Duration']
            : (string) ($row['thoi_gian'] ?? '')),
    ];
}

// [Dòng 55 - 65]: Định dạng câu trả lời văn bản sang HTML (ví dụ: chuyển các liên kết, thẻ đậm/nhạt) và xuất kết quả phản hồi cuối cùng dưới dạng JSON.
$reply = (string) $out['reply'];
$replyHtml = chat_tour_format_reply_html($reply);

echo json_encode([
    'ok' => true,
    'reply' => $reply,
    'reply_html' => $replyHtml,
    'tours' => $toursOut,
    'search_url' => $out['search_url'],
    'intent' => $out['intent'],
], JSON_UNESCAPED_UNICODE);
