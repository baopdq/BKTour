<?php
declare(strict_types=1);

// [Dòng 5 - 15]: Hàm role_display_label trả về nhãn hiển thị tiếng Việt của các vai trò trong hệ thống.
function role_display_label(string $role): string
{
    $map = [
        'customer' => 'Khách hàng',
        'nha_xe' => 'Nhà xe',
        'dieu_phoi' => 'Nhân viên vận hành',
        'admin' => 'Quản trị viên',
        'doi_tac' => 'Đối tác địa điểm',
    ];
    return $map[$role] ?? 'Tài khoản';
}

// [Dòng 18 - 32]: Hàm role_portal_relpath xác định thư mục tương đối tương ứng với vai trò đăng nhập để điều hướng.
function role_portal_relpath(string $role): string
{
    switch ($role) {
        case 'admin':
            return 'admin/';
        case 'nha_xe':
            return 'portal/nha-xe/';
        case 'dieu_phoi':
            return 'portal/dieu-phoi/';
        case 'doi_tac':
            return 'portal/doi-tac/';
        default:
            return 'portal/khach/';
    }
}

// [Dòng 34 - 37]: Hàm role_portal_url tạo địa chỉ URL tuyệt đối dẫn tới trang quản trị/portal tương ứng.
function role_portal_url(string $role): string
{
    return rtrim(SITE_URL, '/') . '/' . role_portal_relpath($role);
}

// [Dòng 40 - 57]: Hàm portal_stats_customer thực hiện tính toán thống kê tổng số đơn đặt tour và chi tiết theo từng trạng thái cho khách hàng.
function portal_stats_customer(mysqli $conn, int $userId): array
{
    $userId = (int) $userId;
    $row = $conn->query(
        "SELECT
            COUNT(*) AS total,
            SUM(trang_thai_don = 'pending') AS pending,
            SUM(trang_thai_don = 'confirmed') AS confirmed,
            SUM(trang_thai_don = 'completed') AS completed
         FROM tbl_booking WHERE Cu_ID = $userId"
    )->fetch_assoc();
    return [
        'total' => (int) ($row['total'] ?? 0),
        'pending' => (int) ($row['pending'] ?? 0),
        'confirmed' => (int) ($row['confirmed'] ?? 0),
        'completed' => (int) ($row['completed'] ?? 0),
    ];
}

// [Dòng 60 - 76]: Hàm portal_stats_nha_xe thực hiện đếm số xe đang hoạt động và số lịch chạy xe sắp tới chưa chốt của một nhà xe cụ thể.
function portal_stats_nha_xe(mysqli $conn, int $nhaId): array
{
    if ($nhaId <= 0) {
        return ['xe' => 0, 'lich_sap' => 0];
    }
    $nhaId = (int) $nhaId;
    $xe = (int) $conn->query(
        "SELECT COUNT(*) c FROM tbl_vehicle WHERE trang_thai = 'active' AND nha_xe_id = $nhaId"
    )->fetch_assoc()['c'];
    $lich = (int) $conn->query(
        "SELECT COUNT(DISTINCT lk.id) c
         FROM tbl_departure_schedule lk
         INNER JOIN tbl_vehicle x ON lk.xe_id = x.id
         WHERE x.nha_xe_id = $nhaId AND lk.ngay_khai_hanh >= CURDATE() AND COALESCE(lk.da_chot, 0) = 0"
    )->fetch_assoc()['c'];
    return ['xe' => $xe, 'lich_sap' => $lich];
}

// [Dòng 79 - 93]: Hàm portal_stats_staff thực hiện lấy thống kê cho nhân viên điều phối bao gồm đơn chờ xử lý, lịch khởi hành hôm nay và sắp tới.
function portal_stats_staff(mysqli $conn): array
{
    $pending = (int) $conn->query(
        "SELECT COUNT(*) c FROM tbl_booking WHERE trang_thai_don = 'pending'"
    )->fetch_assoc()['c'];
    $today = (int) $conn->query(
        "SELECT COUNT(*) c FROM tbl_departure_schedule
         WHERE ngay_khai_hanh = CURDATE() AND COALESCE(da_chot, 0) = 0"
    )->fetch_assoc()['c'];
    $upcoming = (int) $conn->query(
        "SELECT COUNT(*) c FROM tbl_departure_schedule
         WHERE ngay_khai_hanh > CURDATE() AND COALESCE(da_chot, 0) = 0"
    )->fetch_assoc()['c'];
    return ['pending_orders' => $pending, 'lich_hom_nay' => $today, 'lich_sap_toi' => $upcoming];
}

// [Dòng 96 - 99]: Hàm portal_sql_tour_pct_sum tạo biểu thức SQL cộng gộp tổng phần trăm chia sẻ doanh thu trên tour.
function portal_sql_tour_pct_sum(): string
{
    return 'NULLIF(t.pct_chia_web + t.pct_chia_hdv + t.pct_chia_nha_xe + t.pct_chia_doi_tac, 0)';
}

// [Dòng 101 - 106]: Hàm portal_sql_nha_xe_share_amount tạo biểu thức SQL tính toán số tiền được chia dự kiến của nhà xe.
function portal_sql_nha_xe_share_amount(): string
{
    $pctSum = portal_sql_tour_pct_sum();
    return "ROUND(b.tong_tien * t.pct_chia_nha_xe / $pctSum)";
}

// [Dòng 108 - 121]: Hàm portal_sql_lk_belongs_nha_xe tạo mệnh đề SQL kiểm tra xem một lịch khởi hành có thuộc quyền quản lý của một nhà xe hay không.
function portal_sql_lk_belongs_nha_xe(int $nhaId, string $lkAlias = 'lk'): string
{
    $n = (int) $nhaId;
    $lk = $lkAlias;
    return "(
        EXISTS (SELECT 1 FROM tbl_vehicle x0 WHERE x0.id = {$lk}.xe_id AND x0.nha_xe_id = {$n})
        OR EXISTS (
            SELECT 1 FROM tbl_schedule_vehicle sv0
            INNER JOIN tbl_vehicle x0 ON sv0.xe_id = x0.id
            WHERE sv0.lich_id = {$lk}.id AND x0.nha_xe_id = {$n}
        )
    )";
}

// [Dòng 128 - 165]: Hàm portal_revenue_nha_xe tính tổng doanh thu nhà xe đã được chia (hoàn thành) và doanh thu dự kiến (xác nhận) cùng số lượng đơn tương ứng.
function portal_revenue_nha_xe(mysqli $conn, int $nhaId): array
{
    if ($nhaId <= 0) {
        return ['da_chia' => 0, 'du_kien' => 0, 'don_xac_nhan' => 0, 'don_hoan_thanh' => 0];
    }
    $nhaFilter = portal_sql_lk_belongs_nha_xe($nhaId);

    $daChia = (int) $conn->query(
        "SELECT COALESCE(SUM(brs.so_tien), 0) s
         FROM tbl_booking_revenue_split brs
         INNER JOIN tbl_booking b ON brs.booking_id = b.B_ID
         INNER JOIN tbl_departure_schedule lk ON b.schedule_id = lk.id
         WHERE brs.part_key = 'nha_xe' AND $nhaFilter"
    )->fetch_assoc()['s'];

    $share = portal_sql_nha_xe_share_amount();
    $duKienRow = $conn->query(
        "SELECT COALESCE(SUM($share), 0) s, COUNT(*) c
         FROM tbl_booking b
         INNER JOIN tbl_tour t ON b.Tour_ID = t.Tour_ID
         INNER JOIN tbl_departure_schedule lk ON b.schedule_id = lk.id
         WHERE b.trang_thai_don = 'confirmed' AND $nhaFilter"
    )->fetch_assoc();

    $hoanThanh = (int) $conn->query(
        "SELECT COUNT(*) c
         FROM tbl_booking b
         INNER JOIN tbl_departure_schedule lk ON b.schedule_id = lk.id
         WHERE b.trang_thai_don = 'completed' AND $nhaFilter"
    )->fetch_assoc()['c'];

    return [
        'da_chia' => $daChia,
        'du_kien' => (int) ($duKienRow['s'] ?? 0),
        'don_xac_nhan' => (int) ($duKienRow['c'] ?? 0),
        'don_hoan_thanh' => $hoanThanh,
    ];
}

// [Dòng 172 - 191]: Hàm portal_revenue_staff tính tổng doanh thu đơn xác nhận, hoàn thành và số tiền đã phân chia cho toàn hệ thống phục vụ hiển thị của nhân viên điều phối.
function portal_revenue_staff(mysqli $conn): array
{
    $confirmed = $conn->query(
        "SELECT COALESCE(SUM(tong_tien), 0) s, COUNT(*) c FROM tbl_booking WHERE trang_thai_don = 'confirmed'"
    )->fetch_assoc();
    $completed = $conn->query(
        "SELECT COALESCE(SUM(tong_tien), 0) s, COUNT(*) c FROM tbl_booking WHERE trang_thai_don = 'completed'"
    )->fetch_assoc();
    $split = (int) $conn->query(
        "SELECT COALESCE(SUM(so_tien), 0) s FROM tbl_booking_revenue_split"
    )->fetch_assoc()['s'];

    return [
        'tong_don_xac_nhan' => (int) ($confirmed['s'] ?? 0),
        'don_xac_nhan' => (int) ($confirmed['c'] ?? 0),
        'tong_don_hoan_thanh' => (int) ($completed['s'] ?? 0),
        'don_hoan_thanh' => (int) ($completed['c'] ?? 0),
        'da_phan_chia' => $split,
    ];
}

// [Dòng 198 - 226]: Hàm portal_schedules_confirmed_upcoming lấy danh sách lịch khởi hành sắp tới có ít nhất một đơn đặt tour đã xác nhận và tính toán số khách, doanh thu tương ứng.
function portal_schedules_confirmed_upcoming(mysqli $conn, ?int $nhaId = null, int $limit = 15): array
{
    $limit = max(1, min(50, $limit));
    $nhaFilter = $nhaId !== null && $nhaId > 0 ? ' AND ' . portal_sql_lk_belongs_nha_xe($nhaId) : '';
    $share = portal_sql_nha_xe_share_amount();

    $sql = "SELECT lk.id, lk.tour_id, lk.ngay_khai_hanh, lk.gio_xuat_phat, lk.diem_don_chinh, lk.so_cho_con,
            t.ten_tour,
            COUNT(b.B_ID) AS so_don_xac_nhan,
            COALESCE(SUM(b.so_nguoi_lon + b.so_tre_em), 0) AS khach_xac_nhan,
            COALESCE(SUM(b.tong_tien), 0) AS doanh_thu_don,
            COALESCE(SUM($share), 0) AS phan_nha_xe_du_kien
         FROM tbl_departure_schedule lk
         INNER JOIN tbl_tour t ON lk.tour_id = t.Tour_ID
         INNER JOIN tbl_booking b ON b.schedule_id = lk.id AND b.trang_thai_don = 'confirmed'
         WHERE lk.ngay_khai_hanh >= CURDATE() $nhaFilter
         GROUP BY lk.id, lk.tour_id, lk.ngay_khai_hanh, lk.gio_xuat_phat, lk.diem_don_chinh, lk.so_cho_con, t.ten_tour
         ORDER BY lk.ngay_khai_hanh ASC, lk.id ASC
         LIMIT $limit";

    $rows = [];
    $q = $conn->query($sql);
    if ($q) {
        while ($row = $q->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    return $rows;
}

// [Dòng 229 - 268]: Hàm portal_render_confirmed_schedules_table in ra giao diện bảng HTML hiển thị danh sách lịch xe có khách xác nhận kèm thông tin ngày, tour, phương tiện, doanh thu.
function portal_render_confirmed_schedules_table(mysqli $conn, array $rows, bool $showNhaXeShare = false): void
{
    if ($rows === []) {
        echo '<p style="color:var(--text-muted);margin:0;padding:16px 0;">Chưa có lịch sắp tới nào với đơn đã xác nhận.</p>';
        return;
    }
    echo '<div class="portal-table-wrap"><table class="portal-data-table"><thead><tr>';
    echo '<th>Ngày chạy</th><th>Tour</th><th>Xe / nhà xe</th><th>Đơn XN</th><th>Khách</th><th>Doanh thu đơn</th>';
    if ($showNhaXeShare) {
        echo '<th>Phần nhà xe (dự kiến)</th>';
    } else {
        echo '<th>Giờ / đón</th>';
    }
    echo '</tr></thead><tbody>';
    foreach ($rows as $r) {
        $xeLabel = schedule_xe_list_label($conn, (int) $r['id']);
        if ($xeLabel === '') {
            $xeLabel = '—';
        }
        echo '<tr>';
        echo '<td><strong>' . sanitize(date('d/m/Y', strtotime((string) $r['ngay_khai_hanh']))) . '</strong>';
        if (!empty($r['gio_xuat_phat'])) {
            echo '<br><small style="color:var(--text-muted);">' . sanitize((string) $r['gio_xuat_phat']) . '</small>';
        }
        echo '</td>';
        echo '<td>' . sanitize((string) $r['ten_tour']) . '</td>';
        echo '<td><small>' . nl2br(sanitize($xeLabel)) . '</small></td>';
        echo '<td>' . (int) $r['so_don_xac_nhan'] . '</td>';
        echo '<td>' . (int) $r['khach_xac_nhan'] . '</td>';
        echo '<td><strong>' . formatPrice((float) $r['doanh_thu_don']) . '</strong></td>';
        if ($showNhaXeShare) {
            echo '<td><strong style="color:var(--primary);">' . formatPrice((float) $r['phan_nha_xe_du_kien']) . '</strong></td>';
        } else {
            $don = !empty($r['diem_don_chinh']) ? nl2br(sanitize((string) $r['diem_don_chinh'])) : '—';
            echo '<td><small>' . $don . '</small></td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div>';
}
