<?php
/**
 * Schema & helpers: đa xe theo lịch, điểm tập trung, cọc, chia doanh thu, đánh giá, cài đặt cọc toàn cục.
 * Gọi tour_business_schema_ensure($conn) từ getConnection (sau transport + user_roles).
 */

function tour_business_tb_col_exists(mysqli $conn, string $table, string $name): bool
{
    $t = $conn->real_escape_string($table);
    $n = $conn->real_escape_string($name);
    $r = @$conn->query("SHOW COLUMNS FROM `$t` LIKE '$n'");
    return $r && $r->num_rows > 0;
}

function tour_business_schema_ensure(mysqli $conn): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    $conn->query("CREATE TABLE IF NOT EXISTS `lich_khai_hanh_xe` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `lich_id` int(11) NOT NULL,
        `xe_id` int(11) NOT NULL,
        `sort_order` int(11) NOT NULL DEFAULT 0,
        `so_cho_con` int(11) NOT NULL DEFAULT 0,
        PRIMARY KEY (`id`),
        KEY `idx_lkx_lich` (`lich_id`),
        KEY `idx_lkx_xe` (`xe_id`),
        CONSTRAINT `fk_lkx_lich` FOREIGN KEY (`lich_id`) REFERENCES `lich_khai_hanh` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT `fk_lkx_xe` FOREIGN KEY (`xe_id`) REFERENCES `xe` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $conn->query("CREATE TABLE IF NOT EXISTS `tour_diem_tap_trung` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `tour_id` int(11) NOT NULL,
        `ten_diem` varchar(255) NOT NULL,
        `dia_chi` varchar(500) DEFAULT NULL,
        `sort_order` int(11) NOT NULL DEFAULT 0,
        PRIMARY KEY (`id`),
        KEY `idx_ttt_tour` (`tour_id`),
        CONSTRAINT `fk_ttt_tour` FOREIGN KEY (`tour_id`) REFERENCES `tbtour` (`Tour_ID`) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $conn->query("CREATE TABLE IF NOT EXISTS `tbl_tour_review` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `B_ID` int(11) NOT NULL,
        `Tour_ID` int(11) NOT NULL,
        `Cu_ID` int(11) NOT NULL,
        `sao` tinyint(4) NOT NULL DEFAULT 5,
        `noi_dung` text DEFAULT NULL,
        `created_at` datetime DEFAULT current_timestamp(),
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_review_booking` (`B_ID`),
        KEY `idx_rev_tour` (`Tour_ID`),
        CONSTRAINT `fk_rev_booking` FOREIGN KEY (`B_ID`) REFERENCES `tblbooking` (`B_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT `fk_rev_tour` FOREIGN KEY (`Tour_ID`) REFERENCES `tbtour` (`Tour_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT `fk_rev_cu` FOREIGN KEY (`Cu_ID`) REFERENCES `tblcustomer` (`Cu_ID`) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $conn->query("CREATE TABLE IF NOT EXISTS `site_business_settings` (
        `k` varchar(80) NOT NULL,
        `v` text DEFAULT NULL,
        PRIMARY KEY (`k`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $conn->query("CREATE TABLE IF NOT EXISTS `tour_weekly_slot` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `tour_id` int(11) NOT NULL,
        `thu_trong_tuan` tinyint(4) NOT NULL COMMENT '1=Mon..7=Sun',
        `gio_xuat_phat` varchar(10) DEFAULT NULL,
        `so_cho_mac_dinh` int(11) NOT NULL DEFAULT 29,
        `xe_id` int(11) DEFAULT NULL,
        `doi_tac_diem_id` int(11) DEFAULT NULL,
        `diem_don_chinh` varchar(500) DEFAULT NULL,
        PRIMARY KEY (`id`),
        KEY `idx_tws_tour` (`tour_id`),
        CONSTRAINT `fk_tws_tour` FOREIGN KEY (`tour_id`) REFERENCES `tbtour` (`Tour_ID`) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $conn->query("CREATE TABLE IF NOT EXISTS `booking_revenue_split` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `booking_id` int(11) NOT NULL,
        `part_key` varchar(32) NOT NULL,
        `so_tien` decimal(12,0) NOT NULL DEFAULT 0,
        `created_at` datetime DEFAULT current_timestamp(),
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_split_booking_part` (`booking_id`,`part_key`),
        KEY `idx_split_booking` (`booking_id`),
        CONSTRAINT `fk_split_booking` FOREIGN KEY (`booking_id`) REFERENCES `tblbooking` (`B_ID`) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    if (!tour_business_tb_col_exists($conn, 'tbtour', 'xuat_phat_dest_id')) {
        @$conn->query('ALTER TABLE `tbtour` ADD COLUMN `xuat_phat_dest_id` int(11) DEFAULT NULL AFTER `Dest_ID`');
    }
    if (!tour_business_tb_col_exists($conn, 'tbtour', 'coc_phan_tram')) {
        @$conn->query('ALTER TABLE `tbtour` ADD COLUMN `coc_phan_tram` decimal(5,2) NOT NULL DEFAULT 60.00 AFTER `rating`');
    }
    foreach ([
        'pct_chia_web' => '10.00',
        'pct_chia_hdv' => '15.00',
        'pct_chia_nha_xe' => '50.00',
        'pct_chia_doi_tac' => '25.00',
    ] as $c => $def) {
        if (!tour_business_tb_col_exists($conn, 'tbtour', $c)) {
            @$conn->query("ALTER TABLE `tbtour` ADD COLUMN `$c` decimal(5,2) NOT NULL DEFAULT $def AFTER `coc_phan_tram`");
        }
    }

    foreach ([
        'diem_tap_trung_id' => 'int(11) DEFAULT NULL AFTER `schedule_id`',
        'tien_coc' => 'decimal(12,0) NOT NULL DEFAULT 0 AFTER `tong_tien`',
        'tien_con_lai' => 'decimal(12,0) NOT NULL DEFAULT 0 AFTER `tien_coc`',
        'coc_phan_tram_ap_dung' => 'decimal(5,2) NOT NULL DEFAULT 0 AFTER `tien_con_lai`',
        'cs_ghi_chu' => 'text DEFAULT NULL AFTER `ghi_chu`',
    ] as $c => $sqlTail) {
        if (!tour_business_tb_col_exists($conn, 'tblbooking', $c)) {
            @$conn->query("ALTER TABLE `tblbooking` ADD COLUMN `$c` $sqlTail");
        }
    }

    @$conn->query("INSERT IGNORE INTO site_business_settings (k, v) VALUES
        ('deposit_pct_min', '50'),
        ('deposit_pct_max', '75')");

    tour_business_migrate_lkh_xe_from_legacy($conn);
}

function tour_business_migrate_lkh_xe_from_legacy(mysqli $conn): void
{
    $r = @$conn->query(
        "SELECT lk.id, lk.xe_id, lk.so_cho_con FROM lich_khai_hanh lk
         WHERE lk.xe_id IS NOT NULL AND lk.xe_id > 0
           AND NOT EXISTS (SELECT 1 FROM lich_khai_hanh_xe x WHERE x.lich_id = lk.id)
         LIMIT 500"
    );
    if (!$r) {
        return;
    }
    while ($row = $r->fetch_assoc()) {
        $lid = (int) $row['id'];
        $xid = (int) $row['xe_id'];
        $cho = max(0, (int) $row['so_cho_con']);
        $conn->query("INSERT INTO lich_khai_hanh_xe (lich_id, xe_id, sort_order, so_cho_con) VALUES ($lid, $xid, 0, $cho)");
    }
}

function tour_business_get_setting(mysqli $conn, string $key, string $default = ''): string
{
    $k = $conn->real_escape_string($key);
    $row = $conn->query("SELECT v FROM site_business_settings WHERE k = '$k' LIMIT 1")->fetch_assoc();
    if (!$row || $row['v'] === null || $row['v'] === '') {
        return $default;
    }
    return (string) $row['v'];
}

function tour_business_clamp_coc_phan_tram(mysqli $conn, float $tourPct): float
{
    $min = (float) tour_business_get_setting($conn, 'deposit_pct_min', '50');
    $max = (float) tour_business_get_setting($conn, 'deposit_pct_max', '75');
    if ($min > $max) {
        $t = $min;
        $min = $max;
        $max = $t;
    }
    $p = $tourPct;
    if ($p < $min) {
        $p = $min;
    }
    if ($p > $max) {
        $p = $max;
    }
    return round($p, 2);
}

/** Tổng chỗ còn (đồng bộ với cột lich_khai_hanh.so_cho_con khi có bảng con). */
function schedule_total_cho_con(mysqli $conn, int $lichId): int
{
    $lichId = (int) $lichId;
    $q = $conn->query("SELECT COUNT(*) c FROM lich_khai_hanh_xe WHERE lich_id = $lichId");
    $cnt = $q ? (int) $q->fetch_assoc()['c'] : 0;
    if ($cnt === 0) {
        $lk = $conn->query("SELECT so_cho_con FROM lich_khai_hanh WHERE id = $lichId")->fetch_assoc();
        return $lk ? max(0, (int) $lk['so_cho_con']) : 0;
    }
    $s = $conn->query("SELECT COALESCE(SUM(so_cho_con), 0) s FROM lich_khai_hanh_xe WHERE lich_id = $lichId")->fetch_assoc();
    return (int) ($s['s'] ?? 0);
}

function schedule_sync_lk_so_cho_tong(mysqli $conn, int $lichId): void
{
    $lichId = (int) $lichId;
    $q = $conn->query("SELECT COUNT(*) c FROM lich_khai_hanh_xe WHERE lich_id = $lichId");
    if (!$q || (int) $q->fetch_assoc()['c'] === 0) {
        return;
    }
    $s = $conn->query("SELECT COALESCE(SUM(so_cho_con), 0) s FROM lich_khai_hanh_xe WHERE lich_id = $lichId")->fetch_assoc();
    $sum = max(0, (int) ($s['s'] ?? 0));
    $conn->query("UPDATE lich_khai_hanh SET so_cho_con = $sum WHERE id = $lichId");
}

/**
 * Gán lại toàn bộ hàng xe theo lịch (dùng sau khi admin lưu 1 xe + số chỗ bán).
 */
function schedule_rebuild_single_xe_row(mysqli $conn, int $lichId, int $xeId, int $soChoBan): void
{
    $lichId = (int) $lichId;
    $xeId = (int) $xeId;
    $soChoBan = max(0, $soChoBan);
    $conn->query("DELETE FROM lich_khai_hanh_xe WHERE lich_id = $lichId");
    if ($xeId <= 0 || $soChoBan <= 0) {
        return;
    }
    $xr = $conn->query("SELECT so_ghe FROM xe WHERE id = $xeId AND trang_thai = 'active'")->fetch_assoc();
    if (!$xr) {
        return;
    }
    $cap = (int) $xr['so_ghe'];
    $cho = min($soChoBan, $cap);
    $conn->query("INSERT INTO lich_khai_hanh_xe (lich_id, xe_id, sort_order, so_cho_con) VALUES ($lichId, $xeId, 0, $cho)");
    schedule_sync_lk_so_cho_tong($conn, $lichId);
}

/**
 * Cố gắng bổ sung xe cùng nhà xe để đủ chỗ cho $passengers (tăng tổng chỗ trống).
 * @return bool true nếu sau khi mở rộng đủ chỗ
 */
function schedule_try_expand_fleet_for_passengers(mysqli $conn, int $lichId, int $passengers): bool
{
    $lichId = (int) $lichId;
    $passengers = max(1, $passengers);
    $avail = schedule_total_cho_con($conn, $lichId);
    if ($avail >= $passengers) {
        return true;
    }
    $need = $passengers - $avail;

    $used = [];
    $q1 = $conn->query(
        "SELECT lx.xe_id FROM lich_khai_hanh_xe lx WHERE lx.lich_id = $lichId ORDER BY lx.sort_order, lx.id"
    );
    if ($q1) {
        while ($rw = $q1->fetch_assoc()) {
            $used[(int) $rw['xe_id']] = true;
        }
    }
    $lk = $conn->query("SELECT xe_id FROM lich_khai_hanh WHERE id = $lichId")->fetch_assoc();
    $primaryXe = (int) ($lk['xe_id'] ?? 0);

    $nhaId = 0;
    if ($used !== []) {
        $firstXe = (int) array_key_first($used);
        if ($firstXe > 0) {
            $xr = $conn->query("SELECT nha_xe_id FROM xe WHERE id = $firstXe")->fetch_assoc();
            if ($xr) {
                $nhaId = (int) $xr['nha_xe_id'];
            }
        }
    }
    if ($nhaId <= 0 && $primaryXe > 0) {
        $xr = $conn->query("SELECT nha_xe_id FROM xe WHERE id = $primaryXe")->fetch_assoc();
        if ($xr) {
            $nhaId = (int) $xr['nha_xe_id'];
        }
    }
    if ($nhaId <= 0) {
        return schedule_total_cho_con($conn, $lichId) >= $passengers;
    }

    $rowMax = $conn->query("SELECT COALESCE(MAX(sort_order), -1) + 1 sm FROM lich_khai_hanh_xe WHERE lich_id = $lichId")->fetch_assoc();
    $sort = (int) ($rowMax['sm'] ?? 0);

    while ($need > 0) {
        $exclude = implode(',', array_map('intval', array_keys($used)));
        if ($exclude === '') {
            $exclude = '0';
        }
        $nq = $conn->query(
            "SELECT x.id, x.so_ghe FROM xe x
             WHERE x.trang_thai = 'active' AND x.nha_xe_id = $nhaId AND x.id NOT IN ($exclude)
             ORDER BY x.so_ghe DESC, x.id ASC LIMIT 1"
        );
        $nx = $nq ? $nq->fetch_assoc() : null;
        if (!$nx) {
            break;
        }
        $xid = (int) $nx['id'];
        $cap = max(1, (int) $nx['so_ghe']);
        $add = min($need, $cap);
        $conn->query("INSERT INTO lich_khai_hanh_xe (lich_id, xe_id, sort_order, so_cho_con) VALUES ($lichId, $xid, $sort, $add)");
        $used[$xid] = true;
        $sort++;
        $need -= $add;
    }
    schedule_sync_lk_so_cho_tong($conn, $lichId);
    return schedule_total_cho_con($conn, $lichId) >= $passengers;
}

/**
 * Trừ chỗ sau khi đặt: trừ dần từng xe theo thứ tự.
 */
function schedule_decrement_passengers(mysqli $conn, int $lichId, int $passengers): void
{
    $lichId = (int) $lichId;
    $passengers = max(0, $passengers);
    if ($passengers === 0) {
        return;
    }
    $q = $conn->query("SELECT id, so_cho_con FROM lich_khai_hanh_xe WHERE lich_id = $lichId ORDER BY sort_order, id");
    $rows = $q ? $q->fetch_all(MYSQLI_ASSOC) : [];
    if ($rows === []) {
        $conn->query("UPDATE lich_khai_hanh SET so_cho_con = GREATEST(0, so_cho_con - $passengers) WHERE id = $lichId");
        return;
    }
    $rem = $passengers;
    foreach ($rows as $row) {
        if ($rem <= 0) {
            break;
        }
        $rid = (int) $row['id'];
        $sc = (int) $row['so_cho_con'];
        if ($sc <= 0) {
            continue;
        }
        $take = min($rem, $sc);
        $newc = $sc - $take;
        $conn->query("UPDATE lich_khai_hanh_xe SET so_cho_con = $newc WHERE id = $rid");
        $rem -= $take;
    }
    schedule_sync_lk_so_cho_tong($conn, $lichId);
}

/** Nhãn xe (nhiều xe) cho hiển thị */
function schedule_xe_list_label(mysqli $conn, int $lichId): string
{
    $lichId = (int) $lichId;
    $q = $conn->query(
        "SELECT x.bien_so, x.so_ghe, lx.so_cho_con, nx.ten_nha_xe
         FROM lich_khai_hanh_xe lx
         INNER JOIN xe x ON lx.xe_id = x.id
         INNER JOIN nha_xe nx ON x.nha_xe_id = nx.id
         WHERE lx.lich_id = $lichId
         ORDER BY lx.sort_order, lx.id"
    );
    $parts = [];
    if ($q) {
        while ($r = $q->fetch_assoc()) {
            $parts[] = trim($r['ten_nha_xe'] . ' · ' . $r['bien_so'] . ' (còn ' . (int) $r['so_cho_con'] . '/' . (int) $r['so_ghe'] . ' chỗ)');
        }
    }
    if ($parts !== []) {
        return implode(' | ', $parts);
    }
    $lk = $conn->query(
        "SELECT x.bien_so, x.so_ghe, nx.ten_nha_xe FROM lich_khai_hanh lk
         LEFT JOIN xe x ON lk.xe_id = x.id
         LEFT JOIN nha_xe nx ON x.nha_xe_id = nx.id
         WHERE lk.id = $lichId"
    )->fetch_assoc();
    if ($lk && !empty($lk['bien_so'])) {
        return trim(($lk['ten_nha_xe'] ?? '') . ' · ' . $lk['bien_so'] . ' (' . (int) ($lk['so_ghe'] ?? 0) . ' chỗ)');
    }
    return '';
}

function booking_compute_deposit_amounts(mysqli $conn, array $tour, float $tongTien): array
{
    $tpct = isset($tour['coc_phan_tram']) ? (float) $tour['coc_phan_tram'] : 60.0;
    $pct = tour_business_clamp_coc_phan_tram($conn, $tpct);
    $coc = (int) round($tongTien * $pct / 100.0);
    if ($coc > $tongTien) {
        $coc = (int) $tongTien;
    }
    $con = (int) $tongTien - $coc;
    return ['pct' => $pct, 'coc' => $coc, 'con_lai' => $con];
}

/**
 * Sinh bản ghi chia tiền khi đơn hoàn thành (một lần).
 */
function booking_generate_revenue_split(mysqli $conn, int $bookingId): void
{
    $bookingId = (int) $bookingId;
    $ex = $conn->query("SELECT 1 FROM booking_revenue_split WHERE booking_id = $bookingId LIMIT 1");
    if ($ex && $ex->num_rows > 0) {
        return;
    }
    $b = $conn->query(
        "SELECT b.B_ID, b.tong_tien, b.trang_thai_don, t.pct_chia_web, t.pct_chia_hdv, t.pct_chia_nha_xe, t.pct_chia_doi_tac
         FROM tblbooking b INNER JOIN tbtour t ON b.Tour_ID = t.Tour_ID WHERE b.B_ID = $bookingId"
    )->fetch_assoc();
    if (!$b || ($b['trang_thai_don'] ?? '') !== 'completed') {
        return;
    }
    $total = (float) $b['tong_tien'];
    $pw = (float) ($b['pct_chia_web'] ?? 10);
    $ph = (float) ($b['pct_chia_hdv'] ?? 15);
    $pn = (float) ($b['pct_chia_nha_xe'] ?? 50);
    $pd = (float) ($b['pct_chia_doi_tac'] ?? 25);
    $parts = [
        'web' => $pw,
        'hdv' => $ph,
        'nha_xe' => $pn,
        'doi_tac' => $pd,
    ];
    $sumPct = array_sum($parts);
    if ($sumPct <= 0) {
        return;
    }
    $alloc = [];
    $acc = 0;
    $keys = array_keys($parts);
    $lastKey = $keys[count($keys) - 1];
    foreach ($parts as $k => $pct) {
        if ($k === $lastKey) {
            $alloc[$k] = (int) round($total - $acc);
        } else {
            $v = (int) round($total * ($pct / $sumPct));
            $alloc[$k] = $v;
            $acc += $v;
        }
    }
    foreach ($alloc as $pk => $amt) {
        $pkEsc = $conn->real_escape_string($pk);
        $amt = max(0, (int) $amt);
        $conn->query("INSERT INTO booking_revenue_split (booking_id, part_key, so_tien) VALUES ($bookingId, '$pkEsc', $amt)");
    }
}

function tour_update_avg_rating(mysqli $conn, int $tourId): void
{
    $tourId = (int) $tourId;
    $r = $conn->query("SELECT AVG(sao) a FROM tbl_tour_review WHERE Tour_ID = $tourId")->fetch_assoc();
    $avg = $r && $r['a'] !== null ? round((float) $r['a'], 1) : 4.8;
    $conn->query("UPDATE tbtour SET rating = $avg WHERE Tour_ID = $tourId");
}
