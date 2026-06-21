<?php
/**
 * Văn bản tour du lịch — mẫu hành chính công vụ (in / quản lý).
 */
declare(strict_types=1);

// [Dòng 7 - 20]: Hàm tour_documents_org_defaults trả về các giá trị cấu hình thông tin mặc định của công ty lữ hành.
function tour_documents_org_defaults(): array
{
    return [
        'org_ten' => 'CÔNG TY TNHH DU LỊCH TÂY NAM BỘ',
        'org_ten_viet_tat' => SITE_NAME,
        'org_dia_chi' => '88 Hai Bà Trưng, phường Ninh Kiều, thành phố Cần Thơ',
        'org_dien_thoai' => '0912 345 678',
        'org_email' => 'info@dulichtaynam.vn',
        'org_mst' => '1801234567',
        'org_dai_dien' => 'Nguyễn Văn A',
        'org_chuc_vu' => 'Giám đốc',
        'org_giay_uy_quyen' => 'theo Giấy phép kinh doanh lữ hành quốc tế số … do Sở VHTT&DL cấp',
    ];
}

// [Dòng 22 - 36]: Hàm tour_documents_get_org lấy thông tin cấu hình công ty thực tế được tùy biến trong cơ sở dữ liệu.
function tour_documents_get_org(mysqli $conn): array
{
    $org = tour_documents_org_defaults();
    $r = $conn->query('SELECT k, v FROM tbl_site_business_settings WHERE k LIKE "org_%"');
    if ($r) {
        while ($row = $r->fetch_assoc()) {
            $k = (string) ($row['k'] ?? '');
            $v = trim((string) ($row['v'] ?? ''));
            if ($k !== '' && $v !== '') {
                $org[$k] = $v;
            }
        }
    }
    return $org;
}

// [Dòng 39 - 115]: Hàm tour_documents_registry định nghĩa danh mục đăng ký toàn bộ các mẫu văn bản hành chính của hệ thống kèm theo mã viết tắt, mô tả và vai trò được phép truy cập.
function tour_documents_registry(): array
{
    return [
        'hop_dong_du_lich' => [
            'title' => 'Hợp đồng du lịch',
            'code' => 'HĐ-DL',
            'desc' => 'Hợp đồng cung cấp dịch vụ lữ hành giữa doanh nghiệp và khách hàng',
            'roles' => ['admin', 'dieu_phoi', 'customer'],
        ],
        'phieu_dat_dich_vu' => [
            'title' => 'Phiếu đặt dịch vụ du lịch',
            'code' => 'PĐ-DV',
            'desc' => 'Phiếu ghi nhận yêu cầu đặt tour, số khách và giá dự kiến',
            'roles' => ['admin', 'dieu_phoi', 'customer'],
        ],
        'thong_bao_xac_nhan' => [
            'title' => 'Thông báo xác nhận đặt tour',
            'code' => 'TB-XN',
            'desc' => 'Thông báo chính thức về việc nhận đơn và lịch khởi hành',
            'roles' => ['admin', 'dieu_phoi', 'customer'],
        ],
        'danh_sach_hanh_khach' => [
            'title' => 'Danh sách hành khách',
            'code' => 'DS-HK',
            'desc' => 'Bảng kê hành khách tham gia chương trình',
            'roles' => ['admin', 'dieu_phoi'],
        ],
        'phieu_thu_coc' => [
            'title' => 'Phiếu thu tiền đặt cọc',
            'code' => 'PT-COC',
            'desc' => 'Phiếu thu ghi nhận khoản đặt cọc giữ chỗ',
            'roles' => ['admin', 'dieu_phoi', 'customer'],
        ],
        'bien_nhan_thanh_toan' => [
            'title' => 'Biên nhận thanh toán',
            'code' => 'BN-TT',
            'desc' => 'Biên nhận số tiền khách đã thanh toán',
            'roles' => ['admin', 'dieu_phoi', 'customer'],
        ],
        'bien_ban_ban_giao' => [
            'title' => 'Biên bản bàn giao hồ sơ tour',
            'code' => 'BB-BG',
            'desc' => 'Biên bản bàn giao hồ sơ, vé và thông tin hành trình',
            'roles' => ['admin', 'dieu_phoi'],
        ],
        'giay_de_nghi' => [
            'title' => 'Giấy đề nghị tham gia tour',
            'code' => 'ĐN-TG',
            'desc' => 'Giấy đề nghị của khách hàng đăng ký tham gia',
            'roles' => ['admin', 'dieu_phoi', 'customer'],
        ],
        'ban_cam_ket' => [
            'title' => 'Bản cam kết trách nhiệm du lịch',
            'code' => 'CK-TN',
            'desc' => 'Cam kết tuân thủ quy định an toàn và nội quy tour',
            'roles' => ['admin', 'dieu_phoi', 'customer'],
        ],
        'giay_uy_quyen' => [
            'title' => 'Giấy ủy quyền',
            'code' => 'GUQ',
            'desc' => 'Mẫu ủy quyền đại diện ký kết / nhận tài liệu tour',
            'roles' => ['admin', 'dieu_phoi', 'customer'],
        ],
        'thong_bao_huy' => [
            'title' => 'Thông báo hủy / chấm dứt hợp đồng',
            'code' => 'TB-HỦY',
            'desc' => 'Thông báo hủy tour và xử lý hoàn phí (nếu có)',
            'roles' => ['admin', 'dieu_phoi'],
        ],
        'phieu_giao_nhan' => [
            'title' => 'Phiếu giao nhận hành trình',
            'code' => 'PGN',
            'desc' => 'Giao nhận hành khách và tài liệu khi khởi hành',
            'roles' => ['admin', 'dieu_phoi'],
        ],
    ];
}

// [Dòng 117 - 120]: Hàm tour_documents_valid_ma xác minh tính hợp lệ của mã biểu mẫu văn bản truyền vào.
function tour_documents_valid_ma(string $ma): bool
{
    return isset(tour_documents_registry()[$ma]);
}

// [Dòng 122 - 127]: Hàm tour_document_so_hieu sinh chuỗi số hiệu văn bản chính thức (ví dụ: BOOKINGCODE/HĐ-DL/2026).
function tour_document_so_hieu(array $booking, string $docCode): string
{
    $ma = preg_replace('/[^A-Za-z0-9\-]/', '', (string) ($booking['ma_don'] ?? 'BOOK'));
    $y = date('Y');
    return $ma . '/' . $docCode . '/' . $y;
}

// [Dòng 132 - 157]: Hàm tour_documents_load_booking thực hiện truy vấn cơ sở dữ liệu chi tiết thông tin đơn đặt tour phục vụ cho việc điền biểu mẫu.
function tour_documents_load_booking(mysqli $conn, int $bookingId): ?array
{
    $bookingId = (int) $bookingId;
    if ($bookingId <= 0) {
        return null;
    }
    $b = $conn->query(
        "SELECT dt.*, t.ten_tour, t.Price_Adult, t.Price_Child, d.Dest_Name,
            c.Cu_Name, c.Cu_Email, c.Cu_Phone, c.Cu_Address,
            lk.ngay_khai_hanh, lk.diem_don_chinh, lk.gio_xuat_phat,
            x.bien_so, nx.ten_nha_xe,
            dtd.ten_don_vi AS doi_tac_ten, dtd.dien_thoai AS doi_tac_phone,
            tdt.ten_diem AS diem_tap_ten, tdt.dia_chi AS diem_tap_dia_chi
         FROM tbl_booking dt
         JOIN tbl_tour t ON dt.Tour_ID = t.Tour_ID
         LEFT JOIN tbl_destination d ON t.Dest_ID = d.Dest_ID
         JOIN tbl_customer c ON dt.Cu_ID = c.Cu_ID
         LEFT JOIN tbl_departure_schedule lk ON dt.schedule_id = lk.id
         LEFT JOIN tbl_vehicle x ON lk.xe_id = x.id
         LEFT JOIN tbl_transport_provider nx ON x.nha_xe_id = nx.id
         LEFT JOIN tbl_destination_partner dtd ON lk.doi_tac_diem_id = dtd.id
         LEFT JOIN tbl_tour_pickup_point tdt ON dt.diem_tap_trung_id = tdt.id
         WHERE dt.B_ID = $bookingId"
    )->fetch_assoc();
    return $b ?: null;
}

// [Dòng 159 - 173]: Hàm tour_documents_can_view kiểm tra quyền truy cập xem văn bản dựa trên vai trò của tài khoản đang đăng nhập và cấu hình biểu mẫu.
function tour_documents_can_view(int $bookingCuId, array $docMeta): bool
{
    if (!isLoggedIn()) {
        return false;
    }
    $role = current_user_role();
    if ($role === 'admin' || $role === 'dieu_phoi') {
        return true;
    }
    $allowed = $docMeta['roles'] ?? [];
    if ($role === 'customer' && in_array('customer', $allowed, true)) {
        return (int) $_SESSION['user_id'] === $bookingCuId;
    }
    return false;
}

// [Dòng 175 - 181]: Hàm tour_documents_print_css_url sinh địa chỉ URL tệp tin CSS in ấn văn bản đi kèm số phiên bản chống lưu đệm.
function tour_documents_print_css_url(): string
{
    $cssVer = is_file(dirname(__DIR__) . '/css/tour-documents-print.css')
        ? (string) filemtime(dirname(__DIR__) . '/css/tour-documents-print.css')
        : '1';
    return rtrim(SITE_URL, '/') . '/css/tour-documents-print.css?v=' . rawurlencode($cssVer);
}

// [Dòng 184 - 198]: Hàm tour_documents_safe_return lọc và trả về trang quay lại an toàn để tránh bị tấn công chuyển hướng ngoài trang web.
function tour_documents_safe_return(?string $return, string $fallback): string
{
    $return = trim((string) $return);
    if ($return === '') {
        return $fallback;
    }
    $base = rtrim(SITE_URL, '/');
    if (preg_match('#^https?://#i', $return)) {
        return str_starts_with($return, $base) ? $return : $fallback;
    }
    if ($return[0] === '/') {
        return $base . $return;
    }
    return $base . '/' . ltrim(str_replace('\\', '/', $return), '/');
}

// [Dòng 201 - 208]: Hàm tour_documents_view_url sinh đường dẫn xem văn bản độc lập đi kèm tham số quay lại.
function tour_documents_view_url(string $ma, int $bookingId, ?string $return = null): string
{
    $url = rtrim(SITE_URL, '/') . '/xem-van-ban.php?loai=' . rawurlencode($ma) . '&booking_id=' . (int) $bookingId;
    if ($return !== null && $return !== '') {
        $url .= '&return=' . rawurlencode($return);
    }
    return $url;
}

// [Dòng 211 - 214]: Hàm tour_documents_order_page_url sinh đường dẫn trang danh sách tất cả văn bản của đơn đặt.
function tour_documents_order_page_url(int $bookingId): string
{
    return rtrim(SITE_URL, '/') . '/van-ban-don-dat.php?id=' . (int) $bookingId;
}

// [Dòng 217 - 220]: Hàm tour_documents_booking_detail_url sinh đường dẫn xem văn bản nhúng trong chi tiết đơn đặt tour.
function tour_documents_booking_detail_url(string $ma, int $bookingId): string
{
    return tour_documents_order_page_url($bookingId) . '&van_ban=' . rawurlencode($ma);
}

// [Dòng 225 - 234]: Hàm tour_documents_for_booking lọc và trả về danh sách các văn bản hợp lệ có thể xem của một đơn hàng cụ thể.
function tour_documents_for_booking(int $bookingCuId): array
{
    $out = [];
    foreach (tour_documents_registry() as $code => $meta) {
        if (tour_documents_can_view($bookingCuId, $meta)) {
            $out[$code] = $meta;
        }
    }
    return $out;
}

// [Dòng 239 - 269]: Hàm tour_document_render thực hiện tổng hợp dữ liệu, nạp template và kết xuất mã HTML hoàn chỉnh cho văn bản lữ hành tương ứng.
function tour_document_render(mysqli $conn, string $ma, int $bookingId, string $layout = 'full', ?string $backUrl = null): ?string
{
    if (!tour_documents_valid_ma($ma)) {
        return null;
    }
    $booking = tour_documents_load_booking($conn, $bookingId);
    if (!$booking) {
        return null;
    }
    $meta = tour_documents_registry()[$ma];
    if (!tour_documents_can_view((int) $booking['Cu_ID'], $meta)) {
        return null;
    }
    $org = tour_documents_get_org($conn);
    $ctx = [
        'org' => $org,
        'b' => $booking,
        'ma' => $ma,
        'meta' => $meta,
        'so_hieu' => tour_document_so_hieu($booking, $meta['code']),
        'tbl_vehicle_label' => !empty($booking['schedule_id']) ? schedule_xe_list_label($conn, (int) $booking['schedule_id']) : '',
        'ngay_in' => date('d/m/Y'),
        'noi_lap' => 'Cần Thơ',
    ];
    require_once __DIR__ . '/tour_documents_templates.php';
    $fn = 'tour_doc_tpl_' . $ma;
    if (!function_exists($fn)) {
        return null;
    }
    return tour_document_layout($ctx, $fn($ctx), $layout, $backUrl);
}

// [Dòng 271 - 291]: Hàm tour_document_layout đóng vai trò bao bọc cấu trúc HTML trang in (chèn CSS, nút In và nút Quay lại) cho văn bản.
function tour_document_layout(array $ctx, string $bodyHtml, string $layout = 'full', ?string $backUrl = null): string
{
    if ($layout === 'fragment') {
        return '<div class="doc-page">' . $bodyHtml . '</div>';
    }

    $title = htmlspecialchars((string) ($ctx['meta']['title'] ?? 'Văn bản'), ENT_QUOTES, 'UTF-8');
    $so = htmlspecialchars((string) $ctx['so_hieu'], ENT_QUOTES, 'UTF-8');
    $cssUrl = tour_documents_print_css_url();
    $back = $backUrl !== null && $backUrl !== ''
        ? htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8')
        : htmlspecialchars(rtrim(SITE_URL, '/') . '/', ENT_QUOTES, 'UTF-8');

    return '<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8">'
        . '<title>' . $title . ' — ' . $so . '</title>'
        . '<link rel="stylesheet" href="' . htmlspecialchars($cssUrl, ENT_QUOTES, 'UTF-8') . '">'
        . '</head><body class="doc-print-root">'
        . '<div class="doc-toolbar no-print"><button type="button" onclick="window.print()">In văn bản</button>'
        . ' <a href="' . $back . '">← Quay lại</a></div>'
        . '<div class="doc-page">' . $bodyHtml . '</div></body></html>';
}

// [Dòng 293 - 296]: Hàm helper tour_doc_e để lọc nhanh văn bản chống XSS khi kết xuất tài liệu in.
function tour_doc_e(?string $s): string
{
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}

// [Dòng 298 - 301]: Hàm helper tour_doc_money hiển thị định dạng giá trị tiền tệ trong mẫu in.
function tour_doc_money($n): string
{
    return formatPrice((float) $n);
}

// [Dòng 303 - 322]: Hàm tour_doc_header_block sinh khối thông tin hành chính đầu trang bao gồm Tên công ty lữ hành ở cột trái và Quốc hiệu Tiêu ngữ ở cột phải.
function tour_doc_header_block(array $ctx): string
{
    $o = $ctx['org'];
    $donVi = '<div class="doc-org">'
        . '<p class="org-name">' . tour_doc_e($o['org_ten']) . '</p>'
        . '<p class="org-line">Số: ' . tour_doc_e($ctx['so_hieu']) . '</p>'
        . '<p class="org-line">ĐT: ' . tour_doc_e($o['org_dien_thoai']) . ' · Email: ' . tour_doc_e($o['org_email']) . '</p>'
        . '<p class="org-line">Địa chỉ: ' . tour_doc_e($o['org_dia_chi']) . '</p>'
        . '<p class="org-line">MST: ' . tour_doc_e($o['org_mst']) . '</p>'
        . '</div>';
    $quocHieu = '<div class="doc-quoc-hieu">'
        . '<div class="qh-motto">'
        . '<p class="qh-line">CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</p>'
        . '<p class="qh-sub">Độc lập – Tự do – Hạnh phúc</p>'
        . '<div class="qh-underline" aria-hidden="true"></div>'
        . '</div>'
        . '<p class="qh-date">' . tour_doc_e($ctx['noi_lap'] ?? '………………') . ', ngày ' . tour_doc_e($ctx['ngay_in']) . '</p>'
        . '</div>';
    return '<div class="doc-header-grid">' . $donVi . $quocHieu . '</div>';
}

// [Dòng 324 - 327]: Hàm tour_doc_title kết xuất thẻ h1 hiển thị tiêu đề văn bản được in hoa.
function tour_doc_title(string $text): string
{
    return '<h1 class="doc-title">' . tour_doc_e(mb_strtoupper($text, 'UTF-8')) . '</h1>';
}

// [Dòng 329 - 350]: Hàm tour_doc_tour_table kết xuất bảng HTML tóm tắt thông tin chi tiết của tour, ngày giờ đi, số khách, tổng tiền và phần đặt cọc của đơn.
function tour_doc_tour_table(array $ctx): string
{
    $b = $ctx['b'];
    $ngay = !empty($b['ngay_khai_hanh']) ? date('d/m/Y', strtotime($b['ngay_khai_hanh'])) : '—';
    $rows = [
        ['Tên tour / chương trình', (string) $b['ten_tour']],
        ['Điểm đến', (string) ($b['Dest_Name'] ?? '—')],
        ['Mã đơn hàng', (string) $b['ma_don']],
        ['Ngày khởi hành', $ngay . (!empty($b['gio_xuat_phat']) ? ' · ' . $b['gio_xuat_phat'] : '')],
        ['Số khách', 'Người lớn: ' . (int) $b['so_nguoi_lon'] . ' · Trẻ em: ' . (int) $b['so_tre_em']],
        ['Tổng giá trị', tour_doc_money($b['tong_tien'])],
        ['Tiền cọc', tour_doc_money($b['tien_coc'] ?? 0) . ' (' . tour_doc_e((string) ($b['coc_phan_tram_ap_dung'] ?? '')) . '%)'],
        ['Còn lại', tour_doc_money($b['tien_con_lai'] ?? 0)],
        ['Điểm đón / tập trung', trim((string) ($b['diem_tap_ten'] ?? '') . ' ' . (string) ($b['diem_tap_dia_chi'] ?? $b['diem_don_chinh'] ?? ''))],
        ['Phương tiện', $ctx['tbl_vehicle_label'] !== '' ? $ctx['tbl_vehicle_label'] : 'Theo lịch trình'],
    ];
    $h = '<table class="doc-table"><tbody>';
    foreach ($rows as $r) {
        $h .= '<tr><th style="width:32%">' . tour_doc_e($r[0]) . '</th><td>' . tour_doc_e($r[1]) . '</td></tr>';
    }
    return $h . '</tbody></table>';
}

// [Dòng 352 - 365]: Hàm tour_doc_signatures sinh khối chữ ký ký tên xác nhận của Đại diện công ty (Bên A) và Khách hàng (Bên B).
function tour_doc_signatures(array $ctx, string $benBLabel = 'BÊN B (KHÁCH HÀNG)'): string
{
    $o = $ctx['org'];
    $b = $ctx['b'];
    return '<div class="doc-signatures">'
        . '<div class="doc-sign-col"><p class="sign-title">BÊN A (BÊN CUNG CẤP DỊCH VỤ)</p>'
        . '<p class="sign-hint">Ký, ghi rõ họ tên, đóng dấu</p>'
        . '<p class="sign-name">' . tour_doc_e($o['org_dai_dien']) . '</p>'
        . '<p>' . tour_doc_e($o['org_chuc_vu']) . '</p></div>'
        . '<div class="doc-sign-col"><p class="sign-title">' . tour_doc_e($benBLabel) . '</p>'
        . '<p class="sign-hint">Ký, ghi rõ họ tên</p>'
        . '<p class="sign-name">' . tour_doc_e($b['Cu_Name']) . '</p>'
        . '<p>ĐT: ' . tour_doc_e($b['Cu_Phone']) . '</p></div></div>';
}

// [Dòng 367 - 372]: Hàm tour_doc_can_cu sinh nội dung phần căn cứ pháp lý tiêu chuẩn của văn bản.
function tour_doc_can_cu(): string
{
    return '<p class="doc-can-cu-line"><strong>Căn cứ</strong> Bộ luật Dân sự số 91/2015/QH13; Luật Du lịch số 09/2017/QH14;</p>'
        . '<p class="doc-can-cu-line">Nghị định số 168/2017/NĐ-CP quy định chi tiết một số điều của Luật Du lịch;</p>'
        . '<p class="doc-can-cu-line">các văn bản hướng dẫn thi hành và nhu cầu của các bên;</p>';
}
