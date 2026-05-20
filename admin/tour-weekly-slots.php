<?php
require_once __DIR__ . '/../includes/config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/dang-nhap.php?redirect=admin/');
}

$conn = getConnection();
$tour_id = (int) ($_GET['id'] ?? 0);
if ($tour_id <= 0) {
    redirect(SITE_URL . '/admin/tours.php');
}

$tour = $conn->query("SELECT Tour_ID, ten_tour FROM tbtour WHERE Tour_ID = $tour_id")->fetch_assoc();
if (!$tour) {
    redirect(SITE_URL . '/admin/tours.php');
}

$error = '';
$success = '';

$xe_list = $conn->query("SELECT x.id, x.bien_so, x.so_ghe, nx.ten_nha_xe FROM xe x JOIN nha_xe nx ON x.nha_xe_id = nx.id WHERE x.trang_thai = 'active' ORDER BY nx.ten_nha_xe, x.bien_so")->fetch_all(MYSQLI_ASSOC);
$dest_id = (int) ($conn->query("SELECT Dest_ID FROM tbtour WHERE Tour_ID = $tour_id")->fetch_assoc()['Dest_ID'] ?? 0);
$partners = $dest_id > 0
    ? $conn->query("SELECT id, ten_don_vi FROM doi_tac_diem_den WHERE trang_thai = 'active' AND dest_id = $dest_id ORDER BY ten_don_vi")->fetch_all(MYSQLI_ASSOC)
    : $conn->query("SELECT id, ten_don_vi FROM doi_tac_diem_den WHERE trang_thai = 'active' ORDER BY ten_don_vi")->fetch_all(MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_slot'])) {
        $sid = (int) $_POST['delete_slot'];
        if ($sid > 0) {
            $conn->query("DELETE FROM tour_weekly_slot WHERE id = $sid AND tour_id = $tour_id");
            $success = 'Đã xóa khung giờ tuần.';
        }
    } elseif (isset($_POST['thu_trong_tuan'])) {
        $thu = (int) $_POST['thu_trong_tuan'];
        $gio = trim((string) ($_POST['gio_xuat_phat'] ?? ''));
        $socho = (int) ($_POST['so_cho_mac_dinh'] ?? 29);
        $xe_id = (int) ($_POST['xe_id'] ?? 0);
        $doi = (int) ($_POST['doi_tac_diem_id'] ?? 0);
        $diem = trim((string) ($_POST['diem_don_chinh'] ?? ''));
        if ($thu < 1 || $thu > 7) {
            $error = 'Chọn thứ trong tuần (1 = Thứ Hai … 7 = Chủ Nhật).';
        } elseif ($socho < 1) {
            $error = 'Số chỗ phải ≥ 1.';
        } else {
            $gioe = $conn->real_escape_string($gio);
            $dieme = $conn->real_escape_string($diem);
            $xe_sql = $xe_id > 0 ? (string) $xe_id : 'NULL';
            $doi_sql = $doi > 0 ? (string) $doi : 'NULL';
            $conn->query(
                "INSERT INTO tour_weekly_slot (tour_id, thu_trong_tuan, gio_xuat_phat, so_cho_mac_dinh, xe_id, doi_tac_diem_id, diem_don_chinh)
                 VALUES ($tour_id, $thu, " . ($gio === '' ? 'NULL' : "'$gioe'") . ", $socho, $xe_sql, $doi_sql, " . ($diem === '' ? 'NULL' : "'$dieme'") . ')'
            );
            $success = 'Đã thêm khung lặp tuần.';
        }
    } elseif (isset($_POST['generate_weeks'])) {
        $weeks = min(52, max(1, (int) ($_POST['weeks'] ?? 8)));
        $slots = $conn->query("SELECT * FROM tour_weekly_slot WHERE tour_id = $tour_id")->fetch_all(MYSQLI_ASSOC);
        if ($slots === []) {
            $error = 'Chưa có khung tuần nào để sinh lịch.';
        } else {
            $created = 0;
            $start = new DateTimeImmutable('tomorrow');
            $end = $start->modify('+' . ($weeks * 7) . ' days');
            for ($d = $start; $d <= $end; $d = $d->modify('+1 day')) {
                $w = (int) $d->format('N');
                foreach ($slots as $sl) {
                    if ((int) $sl['thu_trong_tuan'] !== $w) {
                        continue;
                    }
                    $dateStr = $d->format('Y-m-d');
                    $ex = $conn->query("SELECT id FROM lich_khai_hanh WHERE tour_id = $tour_id AND ngay_khai_hanh = '$dateStr' LIMIT 1");
                    if ($ex && $ex->num_rows > 0) {
                        continue;
                    }
                    $so = max(1, (int) $sl['so_cho_mac_dinh']);
                    $xe = (int) ($sl['xe_id'] ?? 0);
                    $doi = (int) ($sl['doi_tac_diem_id'] ?? 0);
                    $gio = trim((string) ($sl['gio_xuat_phat'] ?? ''));
                    $diem = trim((string) ($sl['diem_don_chinh'] ?? ''));
                    $gioe = $conn->real_escape_string($gio);
                    $dieme = $conn->real_escape_string($diem);
                    $xe_sql = $xe > 0 ? (string) $xe : 'NULL';
                    $doi_sql = $doi > 0 ? (string) $doi : 'NULL';
                    $conn->query(
                        "INSERT INTO lich_khai_hanh (tour_id, ngay_khai_hanh, so_cho_con, xe_id, doi_tac_diem_id, diem_don_chinh, gio_xuat_phat)
                         VALUES ($tour_id, '$dateStr', $so, $xe_sql, $doi_sql, " . ($diem === '' ? 'NULL' : "'$dieme'") . ', ' . ($gio === '' ? 'NULL' : "'$gioe'") . ')'
                    );
                    $newId = (int) $conn->insert_id;
                    if ($newId > 0 && $xe > 0) {
                        schedule_rebuild_single_xe_row($conn, $newId, $xe, $so);
                    }
                    $created++;
                }
            }
            $success = 'Đã tạo ' . $created . ' lịch khởi hành (bỏ qua ngày đã có).';
        }
    }
}

$slots = $conn->query("SELECT * FROM tour_weekly_slot WHERE tour_id = $tour_id ORDER BY thu_trong_tuan")->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Lịch luân phiên tuần — ' . ($tour['ten_tour'] ?? '');
$adminNav = 'tours';
require __DIR__ . '/includes/layout-start.php';
?>

            <div class="admin-container" style="max-width: 900px; margin: 0 auto;">
                <a href="tour-edit.php?id=<?= $tour_id ?>" style="color:var(--primary);">← Sửa tour</a>
                <h1 style="margin:12px 0;">Lịch luân phiên theo tuần</h1>
                <p style="color:var(--text-muted);"><?= sanitize($tour['ten_tour']) ?></p>

                <?php if ($error): ?><div style="background:#f8d7da;color:#721c24;padding:14px;border-radius:8px;margin:16px 0;"><?= sanitize($error) ?></div><?php endif; ?>
                <?php if ($success): ?><div style="background:#d4edda;color:#155724;padding:14px;border-radius:8px;margin:16px 0;"><?= sanitize($success) ?></div><?php endif; ?>

                <div style="background:#e8f6fc;padding:14px;border-radius:8px;margin:16px 0;font-size:14px;">
                    Mỗi khung = một thứ trong tuần (VD: thứ 7 hàng tuần). Nút «Sinh lịch» tạo các ngày <code>lich_khai_hanh</code> tương ứng trong N tuần tới (không ghi đè ngày đã có).
                </div>

                <div class="card" style="background:var(--white);border:1px solid var(--border);border-radius:var(--radius);padding:20px;margin-bottom:20px;">
                    <h2 style="font-size:16px;margin:0 0 12px;">Thêm khung tuần</h2>
                    <form method="post" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:12px;align-items:end;">
                        <div>
                            <label>Thứ (1–7) *</label>
                            <input type="number" name="thu_trong_tuan" min="1" max="7" required style="width:100%;padding:10px;border:1px solid var(--border);border-radius:8px;">
                        </div>
                        <div>
                            <label>Giờ xuất phát</label>
                            <input type="text" name="gio_xuat_phat" placeholder="06:00" style="width:100%;padding:10px;border:1px solid var(--border);border-radius:8px;">
                        </div>
                        <div>
                            <label>Số chỗ bán</label>
                            <input type="number" name="so_cho_mac_dinh" min="1" value="29" style="width:100%;padding:10px;border:1px solid var(--border);border-radius:8px;">
                        </div>
                        <div>
                            <label>Xe mặc định</label>
                            <select name="xe_id" style="width:100%;padding:10px;border:1px solid var(--border);border-radius:8px;">
                                <option value="0">— Chưa gán —</option>
                                <?php foreach ($xe_list as $x): ?>
                                    <option value="<?= (int) $x['id'] ?>"><?= sanitize($x['ten_nha_xe'] . ' · ' . $x['bien_so']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div style="grid-column:1/-1;">
                            <label>Đối tác điểm</label>
                            <select name="doi_tac_diem_id" style="width:100%;max-width:400px;padding:10px;border:1px solid var(--border);border-radius:8px;">
                                <option value="0">— Không —</option>
                                <?php foreach ($partners as $p): ?>
                                    <option value="<?= (int) $p['id'] ?>"><?= sanitize($p['ten_don_vi']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div style="grid-column:1/-1;">
                            <label>Điểm đón chính</label>
                            <textarea name="diem_don_chinh" rows="2" style="width:100%;padding:10px;border:1px solid var(--border);border-radius:8px;"></textarea>
                        </div>
                        <button type="submit" class="btn-primary" style="padding:10px 18px;">Thêm khung</button>
                    </form>
                </div>

                <div class="card" style="background:var(--white);border:1px solid var(--border);border-radius:var(--radius);padding:20px;margin-bottom:20px;">
                    <h2 style="font-size:16px;margin:0 0 12px;">Sinh lịch hàng loạt</h2>
                    <form method="post" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;">
                        <div>
                            <label>Số tuần</label>
                            <input type="number" name="weeks" value="8" min="1" max="52" style="width:100px;padding:10px;border:1px solid var(--border);border-radius:8px;">
                        </div>
                        <button type="submit" name="generate_weeks" value="1" class="btn-primary" style="padding:10px 18px;">Sinh lịch</button>
                    </form>
                </div>

                <div class="card" style="background:var(--white);border:1px solid var(--border);border-radius:var(--radius);padding:20px;">
                    <h2 style="font-size:16px;margin:0 0 12px;">Khung đã cấu hình</h2>
                    <?php if ($slots === []): ?>
                        <p style="color:var(--text-muted);">Chưa có.</p>
                    <?php else: ?>
                        <table style="width:100%;font-size:14px;border-collapse:collapse;">
                            <tr style="background:var(--bg);text-align:left;">
                                <th style="padding:8px;">Thứ</th>
                                <th style="padding:8px;">Giờ</th>
                                <th style="padding:8px;">Chỗ</th>
                                <th style="padding:8px;"></th>
                            </tr>
                            <?php foreach ($slots as $s): ?>
                                <tr style="border-bottom:1px solid var(--border);">
                                    <td style="padding:8px;"><?= (int) $s['thu_trong_tuan'] ?></td>
                                    <td style="padding:8px;"><?= sanitize($s['gio_xuat_phat'] ?? '') ?></td>
                                    <td style="padding:8px;"><?= (int) $s['so_cho_mac_dinh'] ?></td>
                                    <td style="padding:8px;">
                                        <form method="post" style="display:inline;" onsubmit="return confirm('Xóa?');">
                                            <input type="hidden" name="delete_slot" value="<?= (int) $s['id'] ?>">
                                            <button type="submit" class="btn-outline" style="padding:4px 10px;font-size:12px;">Xóa</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </table>
                    <?php endif; ?>
                </div>
            </div>

<?php require __DIR__ . '/includes/layout-end.php';
