<?php
/**
 * Sổ thu chi đối tác địa điểm — đối soát với admin.
 */
declare(strict_types=1);

// [Dòng 7 - 38]: Định nghĩa hàm partner_ledger_schema_ensure đảm bảo khởi tạo bảng tbl_partner_ledger lưu trữ dữ liệu đối soát tài chính với đối tác địa điểm.
function partner_ledger_schema_ensure(mysqli $conn): void
{
    static $done = false;
    if ($done) {
        return;
    }

    $conn->query(
        "CREATE TABLE IF NOT EXISTS `tbl_partner_ledger` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `doi_tac_diem_id` int(11) NOT NULL,
            `loai` enum('thu','chi') NOT NULL,
            `nguon` varchar(24) NOT NULL DEFAULT 'manual',
            `booking_id` int(11) DEFAULT NULL,
            `split_id` int(11) DEFAULT NULL,
            `so_tien` decimal(12,0) NOT NULL DEFAULT 0,
            `noi_dung` varchar(500) NOT NULL,
            `ngay_giao_dich` date NOT NULL,
            `trang_thai` varchar(24) NOT NULL DEFAULT 'cho_doi_soat',
            `ghi_chu` text DEFAULT NULL,
            `created_by` int(11) DEFAULT NULL,
            `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_ledger_dt` (`doi_tac_diem_id`),
            KEY `idx_ledger_ngay` (`ngay_giao_dich`),
            KEY `idx_ledger_tt` (`trang_thai`),
            UNIQUE KEY `uq_ledger_split` (`split_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $done = true;
}

// [Dòng 41 - 49]: Định nghĩa hàm partner_ledger_status_labels trả về mảng danh mục nhãn hiển thị trạng thái giao dịch thu chi của đối tác.
function partner_ledger_status_labels(): array
{
    return [
        'cho_doi_soat' => 'Chờ đối soát',
        'doi_tac_xac_nhan' => 'Đối tác xác nhận',
        'admin_duyet' => 'Admin đã duyệt',
        'tu_choi' => 'Từ chối',
    ];
}

// [Dòng 51 - 54]: Hàm partner_ledger_valid_status kiểm tra xem chuỗi trạng thái đưa vào có hợp lệ hay không.
function partner_ledger_valid_status(string $st): bool
{
    return isset(partner_ledger_status_labels()[$st]);
}

// [Dòng 57 - 94]: Hàm partner_ledger_sync_revenue_splits đồng bộ dữ liệu chia sẻ doanh thu từ bảng chia doanh thu thực tế của booking sang bảng sổ cái đối soát.
function partner_ledger_sync_revenue_splits(mysqli $conn, int $doiTacId): int
{
    partner_ledger_schema_ensure($conn);
    $doiTacId = (int) $doiTacId;
    if ($doiTacId <= 0) {
        return 0;
    }

    $q = $conn->query(
        "SELECT brs.id AS split_id, brs.so_tien, brs.created_at, b.B_ID AS booking_id, b.ma_don, t.ten_tour
         FROM tbl_booking_revenue_split brs
         INNER JOIN tbl_booking b ON brs.booking_id = b.B_ID
         INNER JOIN tbl_tour t ON b.Tour_ID = t.Tour_ID
         INNER JOIN tbl_departure_schedule lk ON b.schedule_id = lk.id
         WHERE brs.part_key = 'doi_tac' AND lk.doi_tac_diem_id = $doiTacId
           AND NOT EXISTS (SELECT 1 FROM tbl_partner_ledger dl WHERE dl.split_id = brs.id)"
    );
    $n = 0;
    if (!$q) {
        return 0;
    }
    while ($row = $q->fetch_assoc()) {
        $splitId = (int) $row['split_id'];
        $bid = (int) $row['booking_id'];
        $amt = max(0, (int) $row['so_tien']);
        $ngay = date('Y-m-d', strtotime((string) $row['created_at']));
        $nd = 'Chia doanh thu đơn ' . (string) $row['ma_don'] . ' — ' . (string) $row['ten_tour'];
        $ndE = $conn->real_escape_string($nd);
        $conn->query(
            "INSERT INTO tbl_partner_ledger (doi_tac_diem_id, loai, nguon, booking_id, split_id, so_tien, noi_dung, ngay_giao_dich, trang_thai)
             VALUES ($doiTacId, 'thu', 'chia_doanh_thu', $bid, $splitId, $amt, '$ndE', '$ngay', 'cho_doi_soat')"
        );
        if ($conn->affected_rows > 0) {
            $n++;
        }
    }
    return $n;
}

// [Dòng 99 - 126]: Hàm partner_ledger_totals truy vấn tổng hợp số tiền thu, số tiền chi và số dư còn lại của đối tác địa điểm, hỗ trợ lọc theo tháng và theo trạng thái đối soát.
function partner_ledger_totals(mysqli $conn, int $doiTacId, string $monthYm = '', ?string $statusOnly = null): array
{
    partner_ledger_schema_ensure($conn);
    $doiTacId = (int) $doiTacId;
    $where = "doi_tac_diem_id = $doiTacId";
    if ($monthYm !== '' && preg_match('/^\d{4}-\d{2}$/', $monthYm)) {
        $where .= " AND DATE_FORMAT(ngay_giao_dich, '%Y-%m') = '" . $conn->real_escape_string($monthYm) . "'";
    }
    if ($statusOnly !== null && partner_ledger_valid_status($statusOnly)) {
        $where .= " AND trang_thai = '" . $conn->real_escape_string($statusOnly) . "'";
    }

    $thu = 0;
    $chi = 0;
    $r = $conn->query(
        "SELECT loai, COALESCE(SUM(so_tien), 0) s FROM tbl_partner_ledger WHERE $where GROUP BY loai"
    );
    if ($r) {
        while ($row = $r->fetch_assoc()) {
            if (($row['loai'] ?? '') === 'thu') {
                $thu = (int) $row['s'];
            } elseif (($row['loai'] ?? '') === 'chi') {
                $chi = (int) $row['s'];
            }
        }
    }
    return ['thu' => $thu, 'chi' => $chi, 'con_lai' => $thu - $chi];
}
