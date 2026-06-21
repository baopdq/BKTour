<?php
require_once __DIR__ . '/../includes/config.php';

// [Dòng 4 - 6]: Kiểm tra trạng thái đăng nhập và quyền quản trị Admin.
if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/dang-nhap.php?redirect=admin/');
}

// [Dòng 8 - 43]: Khởi tạo kết nối DB, lấy ID của tour từ GET URL. Nếu không gán ID, hiển thị giao diện chọn nhanh tour để quản lý lịch tuần.
$conn = getConnection();
$tour_id = (int) ($_GET['id'] ?? 0);
if ($tour_id <= 0) {
    $pageTitle = 'Lịch tuần';
    $adminNav = 'tour-weekly';
    $tours = $conn->query("SELECT Tour_ID, ten_tour FROM tbl_tour ORDER BY ten_tour")->fetch_all(MYSQLI_ASSOC);
    require __DIR__ . '/includes/layout-start.php';
    ?>
            <div class="admin-container" style="max-width: 900px; margin: 0 auto;">
                <h1 style="margin:12px 0;">Lịch tuần</h1>
                <p style="color:var(--text-muted);">Chọn tour để quản lý lịch tuần.</p>
                <div class="card" style="background:var(--white);border:1px solid var(--border);border-radius:var(--radius);padding:20px;">
                    <?php if ($tours === []): ?>
                        <p style="color:var(--text-muted);">Chưa có tour nào trong hệ thống.</p>
                    <?php else: ?>
                        <table style="width:100%;font-size:14px;border-collapse:collapse;">
                            <tr style="background:var(--bg);text-align:left;">
                                <th style="padding:8px;">Tour</th>
                                <th style="padding:8px; text-align:right;">Hành động</th>
                            </tr>
                            <?php foreach ($tours as $t): ?>
                                <tr style="border-bottom:1px solid var(--border);">
                                    <td style="padding:8px;"><?= sanitize($t['ten_tour']) ?></td>
                                    <td style="padding:8px; text-align:right;">
                                        <a href="tour-weekly-slots.php?id=<?= (int) $t['Tour_ID'] ?>" class="btn-outline" style="padding:6px 12px;">Quản lý</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
    <?php
    require __DIR__ . '/includes/layout-end.php';
    exit;
}

// [Dòng 45 - 48]: Kiểm tra sự tồn tại của tour chỉ định. Chuyển hướng về trang danh sách tour nếu không có dữ liệu.
$tour = $conn->query("SELECT Tour_ID, ten_tour FROM tbl_tour WHERE Tour_ID = $tour_id")->fetch_assoc();
if (!$tour) {
    redirect(SITE_URL . '/admin/tours.php');
}

$error = '';
$success = '';

// [Dòng 53 - 57]: Lấy danh sách xe đang hoạt động và đối tác điểm đến để gán tự động khi thiết lập lịch tuần.
$xe_list = $conn->query("SELECT x.id, x.bien_so, x.so_ghe, nx.ten_nha_xe FROM tbl_vehicle x JOIN tbl_transport_provider nx ON x.nha_xe_id = nx.id WHERE x.trang_thai = 'active' ORDER BY nx.ten_nha_xe, x.bien_so")->fetch_all(MYSQLI_ASSOC);
$dest_id = (int) ($conn->query("SELECT Dest_ID FROM tbl_tour WHERE Tour_ID = $tour_id")->fetch_assoc()['Dest_ID'] ?? 0);
$partners = $dest_id > 0
    ? $conn->query("SELECT id, ten_don_vi FROM tbl_destination_partner WHERE trang_thai = 'active' AND dest_id = $dest_id ORDER BY ten_don_vi")->fetch_all(MYSQLI_ASSOC)
    : $conn->query("SELECT id, ten_don_vi FROM tbl_destination_partner WHERE trang_thai = 'active' ORDER BY ten_don_vi")->fetch_all(MYSQLI_ASSOC);

// [Dòng 59 - 137]: Xử lý POST gửi từ các biểu mẫu: xóa khung giờ tuần (delete_slot), thêm khung lặp tuần (thu_trong_tuan) hoặc tự động sinh hàng loạt lịch khởi hành cho N tuần tới.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_slot'])) {
        $sid = (int) $_POST['delete_slot'];
        if ($sid > 0) {
            $conn->query("DELETE FROM tbl_tour_weekly_slot WHERE id = $sid AND tour_id = $tour_id");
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
                "INSERT INTO tbl_tour_weekly_slot (tour_id, thu_trong_tuan, gio_xuat_phat, so_cho_mac_dinh, xe_id, doi_tac_diem_id, diem_don_chinh)
                 VALUES ($tour_id, $thu, " . ($gio === '' ? 'NULL' : "'$gioe'") . ", $socho, $xe_sql, $doi_sql, " . ($diem === '' ? 'NULL' : "'$dieme'") . ')'
            );
            $success = 'Đã thêm khung lặp tuần.';
        }
    } elseif (isset($_POST['generate_weeks'])) {
        $weeks = min(52, max(1, (int) ($_POST['weeks'] ?? 8)));
        $slots = $conn->query(
            "SELECT sl.*, x.id AS real_xe_id, dp.id AS real_doi_tac_id
             FROM tbl_tour_weekly_slot sl
             LEFT JOIN tbl_vehicle x ON sl.xe_id = x.id
             LEFT JOIN tbl_destination_partner dp ON sl.doi_tac_diem_id = dp.id
             WHERE sl.tour_id = $tour_id"
        )->fetch_all(MYSQLI_ASSOC);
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
                    $ex = $conn->query("SELECT id FROM tbl_departure_schedule WHERE tour_id = $tour_id AND ngay_khai_hanh = '$dateStr' LIMIT 1");
                    if ($ex && $ex->num_rows > 0) {
                        continue;
                    }
                    $so = max(1, (int) $sl['so_cho_mac_dinh']);
                    $xe = $sl['real_xe_id'] !== null ? (int) $sl['real_xe_id'] : 0;
                    $doi = $sl['real_doi_tac_id'] !== null ? (int) $sl['real_doi_tac_id'] : 0;
                    $gio = trim((string) ($sl['gio_xuat_phat'] ?? ''));
                    $diem = trim((string) ($sl['diem_don_chinh'] ?? ''));
                    $gioe = $conn->real_escape_string($gio);
                    $dieme = $conn->real_escape_string($diem);
                    $xe_sql = $xe > 0 ? (string) $xe : 'NULL';
                    $doi_sql = $doi > 0 ? (string) $doi : 'NULL';
                    $conn->query(
                        "INSERT INTO tbl_departure_schedule (tour_id, ngay_khai_hanh, so_cho_con, xe_id, doi_tac_diem_id, diem_don_chinh, gio_xuat_phat)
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

// [Dòng 139]: Lấy toàn bộ danh sách các cấu hình lặp tuần đã cài đặt cho tour này.
$slots = $conn->query("SELECT * FROM tbl_tour_weekly_slot WHERE tour_id = $tour_id ORDER BY thu_trong_tuan")->fetch_all(MYSQLI_ASSOC);

// [Dòng 141 - 143]: Cấu hình tiêu đề trang, menu quản trị hiện tại và gọi bố cục trang bắt đầu layout-start.php.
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
                    Mỗi khung = một thứ trong tuần (VD: thứ 7 hàng tuần). Nút «Sinh lịch» tạo các ngày <code>tbl_departure_schedule</code> tương ứng trong N tuần tới (không ghi đè ngày đã có).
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
