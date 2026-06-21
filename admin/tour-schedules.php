<?php
require_once __DIR__ . '/../includes/config.php';

// [Dòng 4 - 6]: Kiểm tra trạng thái đăng nhập và quyền truy cập Admin của người dùng.
if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/dang-nhap.php?redirect=admin/');
}

// [Dòng 8]: Khởi tạo kết nối tới cơ sở dữ liệu.
$conn = getConnection();

// [Dòng 10 - 13]: Lấy ID của tour từ URL (GET) và kiểm tra tính hợp lệ.
$tour_id = (int) ($_GET['id'] ?? 0);
if ($tour_id <= 0) {
    redirect(SITE_URL . '/admin/tours.php');
}

// [Dòng 15 - 18]: Truy vấn thông tin chi tiết tour và điểm đến của tour. Chuyển hướng nếu không tồn tại.
$tour = $conn->query("SELECT t.*, d.Dest_Name FROM tbl_tour t LEFT JOIN tbl_destination d ON t.Dest_ID = d.Dest_ID WHERE t.Tour_ID = $tour_id")->fetch_assoc();
if (!$tour) {
    redirect(SITE_URL . '/admin/tours.php');
}

// [Dòng 20 - 25]: Lấy danh sách đối tác điểm đến đang hoạt động (lọc theo điểm đến của tour nếu có).
$dest_id = (int) ($tour['Dest_ID'] ?? 0);
$partners = $conn->query(
    $dest_id > 0
        ? "SELECT id, ten_don_vi FROM tbl_destination_partner WHERE trang_thai = 'active' AND dest_id = $dest_id ORDER BY ten_don_vi"
        : "SELECT id, ten_don_vi FROM tbl_destination_partner WHERE trang_thai = 'active' ORDER BY ten_don_vi"
)->fetch_all(MYSQLI_ASSOC);

// [Dòng 27 - 28]: Lấy danh sách các nhà xe và danh sách xe đang hoạt động để phân xe cho lịch khởi hành.
$nha_list = $conn->query("SELECT id, ten_nha_xe FROM tbl_transport_provider WHERE trang_thai = 'active' ORDER BY ten_nha_xe")->fetch_all(MYSQLI_ASSOC);
$xe_list = $conn->query("SELECT x.id, x.nha_xe_id, x.bien_so, x.so_ghe, nx.ten_nha_xe FROM tbl_vehicle x JOIN tbl_transport_provider nx ON x.nha_xe_id = nx.id WHERE x.trang_thai = 'active' AND nx.trang_thai = 'active' ORDER BY nx.ten_nha_xe, x.bien_so")->fetch_all(MYSQLI_ASSOC);

$error = '';
$success = '';

// [Dòng 33 - 40]: Xử lý yêu cầu xóa lịch khởi hành của tour thông qua tham số GET 'action=delete'.
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['sid'])) {
    $sid = (int) $_GET['sid'];
    if ($sid > 0) {
        $conn->query("DELETE FROM tbl_departure_schedule WHERE id = $sid AND tour_id = $tour_id");
    }
    header('Location: tour-schedules.php?id=' . $tour_id);
    exit();
}

// [Dòng 42 - 49]: Xử lý yêu cầu chốt lịch (đóng đặt tour) thủ công thông qua GET 'action=chot'.
if (isset($_GET['action']) && $_GET['action'] === 'chot' && isset($_GET['sid'])) {
    $sid = (int) $_GET['sid'];
    if ($sid > 0) {
        $conn->query("UPDATE tbl_departure_schedule SET da_chot = 1, ngay_chot = NOW() WHERE id = $sid AND tour_id = $tour_id AND da_chot = 0");
    }
    header('Location: tour-schedules.php?id=' . $tour_id);
    exit();
}

// [Dòng 51 - 80]: Xử lý gửi email thông báo phân công lịch, xe cho các bên liên quan thông qua GET 'action=notify'.
if (isset($_GET['action']) && $_GET['action'] === 'notify' && isset($_GET['sid'])) {
    $sid = (int) $_GET['sid'];
    if ($sid <= 0) {
        $error = 'Mã lịch không hợp lệ.';
    } else {
        require_once __DIR__ . '/../includes/schedule_assignment_notify.php';
        $chk = $conn->query("SELECT xe_id FROM tbl_departure_schedule WHERE id = $sid AND tour_id = $tour_id")->fetch_assoc();
        $hasX = $conn->query("SELECT 1 FROM tbl_schedule_vehicle WHERE lich_id = $sid LIMIT 1");
        $hasXeRows = $hasX && $hasX->num_rows > 0;
        if (!$chk || ((int) ($chk['xe_id'] ?? 0) <= 0 && !$hasXeRows)) {
            $error = 'Chỉ gửi thông báo khi lịch đã gán xe.';
        } else {
            $nr = schedule_assignment_notify($conn, $sid, $tour_id);
            $parts = [];
            if ($nr['sent'] > 0) {
                $parts[] = 'Đã gửi ' . $nr['sent'] . ' email thông báo.';
            }
            if ($nr['failed'] > 0) {
                $parts[] = 'Gửi không thành công: ' . $nr['failed'] . ' (xem logs/schedule-notify.log hoặc cấu hình mail PHP).';
            }
            if ($nr['sent'] === 0 && $nr['failed'] === 0 && $nr['messages'] !== []) {
                $parts[] = implode(' ', $nr['messages']);
            }
            $success = implode(' ', $parts);
            if ($success === '') {
                $error = 'Không gửi được email (không có người nhận hợp lệ).';
            }
        }
    }
}

// [Dòng 82 - 167]: Xử lý POST để thêm mới lịch khởi hành hoặc cập nhật lịch khởi hành hiện có của tour (bao gồm kiểm tra tính hợp lệ của số lượng chỗ so với số ghế xe, lưu dữ liệu và gửi thông báo nếu được tick chọn).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ngay = trim((string) ($_POST['ngay_khai_hanh'] ?? ''));
    $so_cho = (int) ($_POST['so_cho_con'] ?? 0);
    $xe_id = (int) ($_POST['xe_id'] ?? 0);
    $doi_id = (int) ($_POST['doi_tac_diem_id'] ?? 0);
    $diem_don = trim((string) ($_POST['diem_don_chinh'] ?? ''));
    $gio = trim((string) ($_POST['gio_xuat_phat'] ?? ''));
    $edit_sid = (int) ($_POST['schedule_edit_id'] ?? 0);
    $hd_name = trim((string) ($_POST['huong_dan_name'] ?? ''));
    $hd_phone = trim((string) ($_POST['huong_dan_phone'] ?? ''));
    $hd_email = trim((string) ($_POST['huong_dan_email'] ?? ''));
    $gui_tb = isset($_POST['gui_thong_bao']) && (string) $_POST['gui_thong_bao'] === '1';

    $hdn_e = $conn->real_escape_string($hd_name);
    $hdp_e = $conn->real_escape_string($hd_phone);
    $hde_e = $conn->real_escape_string($hd_email);
    $huong_sql = 'huong_dan_name=' . ($hd_name === '' ? 'NULL' : "'$hdn_e'") . ', huong_dan_phone=' . ($hd_phone === '' ? 'NULL' : "'$hdp_e'") . ', huong_dan_email=' . ($hd_email === '' ? 'NULL' : "'$hde_e'");

    if ($ngay === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $ngay)) {
        $error = 'Ngày khởi hành không hợp lệ.';
    } elseif ($so_cho < 1) {
        $error = 'Số chỗ bán phải ≥ 1.';
    } else {
        $max_ghe = null;
        if ($xe_id > 0) {
            $xr = $conn->query("SELECT so_ghe FROM tbl_vehicle WHERE id = $xe_id AND trang_thai = 'active'")->fetch_assoc();
            if (!$xr) {
                $error = 'Xe không tồn tại hoặc đã ẩn.';
            } else {
                $max_ghe = (int) $xr['so_ghe'];
                if ($so_cho > $max_ghe) {
                    $error = 'Số chỗ bán (' . $so_cho . ') không được vượt số ghế xe (' . $max_ghe . ').';
                }
            }
        }
        if ($error === '') {
            $ngay_e = $conn->real_escape_string($ngay);
            $diem_e = $conn->real_escape_string($diem_don);
            $gio_e = $conn->real_escape_string($gio);
            $xe_sql = $xe_id > 0 ? (string) $xe_id : 'NULL';
            $doi_sql = $doi_id > 0 ? (string) $doi_id : 'NULL';
            $saved_sid = 0;
            if ($edit_sid > 0) {
                $chk = $conn->query("SELECT id, COALESCE(da_chot, 0) AS da_chot FROM tbl_departure_schedule WHERE id = $edit_sid AND tour_id = $tour_id")->fetch_assoc();
                if (!$chk) {
                    $error = 'Lịch không thuộc tour này.';
                } elseif ((int) $chk['da_chot'] !== 0) {
                    $error = 'Lịch đã chốt, không thể chỉnh sửa.';
                } else {
                    $conn->query("UPDATE tbl_departure_schedule SET ngay_khai_hanh='$ngay_e', so_cho_con=$so_cho, xe_id=$xe_sql, doi_tac_diem_id=$doi_sql, diem_don_chinh=" . ($diem_don === '' ? 'NULL' : "'$diem_e'") . ", gio_xuat_phat=" . ($gio === '' ? 'NULL' : "'$gio_e'") . ", $huong_sql WHERE id = $edit_sid");
                    $success = 'Đã cập nhật lịch.';
                    $saved_sid = $edit_sid;
                    if ($xe_id > 0) {
                        schedule_rebuild_single_xe_row($conn, $saved_sid, $xe_id, $so_cho);
                    } else {
                        $conn->query('DELETE FROM tbl_schedule_vehicle WHERE lich_id = ' . $saved_sid);
                    }
                }
            } else {
                $conn->query("INSERT INTO tbl_departure_schedule (tour_id, ngay_khai_hanh, so_cho_con, xe_id, doi_tac_diem_id, diem_don_chinh, gio_xuat_phat, huong_dan_name, huong_dan_phone, huong_dan_email) VALUES ($tour_id, '$ngay_e', $so_cho, $xe_sql, $doi_sql, " . ($diem_don === '' ? 'NULL' : "'$diem_e'") . ", " . ($gio === '' ? 'NULL' : "'$gio_e'") . ', ' . ($hd_name === '' ? 'NULL' : "'$hdn_e'") . ', ' . ($hd_phone === '' ? 'NULL' : "'$hdp_e'") . ', ' . ($hd_email === '' ? 'NULL' : "'$hde_e'") . ')');
                $success = 'Đã thêm lịch khởi hành.';
                $saved_sid = (int) $conn->insert_id;
                if ($saved_sid > 0 && $xe_id > 0) {
                    schedule_rebuild_single_xe_row($conn, $saved_sid, $xe_id, $so_cho);
                }
            }
            if ($error === '' && $gui_tb && $xe_id > 0 && $saved_sid > 0) {
                require_once __DIR__ . '/../includes/schedule_assignment_notify.php';
                $nr = schedule_assignment_notify($conn, $saved_sid, $tour_id);
                $extra = [];
                if ($nr['sent'] > 0) {
                    $extra[] = 'Đã gửi ' . $nr['sent'] . ' email thông báo tới đối tác / nhà xe / HDV.';
                }
                if ($nr['failed'] > 0) {
                    $extra[] = 'Một số email gửi lỗi (' . $nr['failed'] . ').';
                }
                if ($nr['sent'] === 0 && $nr['failed'] === 0 && $nr['messages'] !== []) {
                    $extra[] = implode(' ', $nr['messages']);
                }
                if ($extra !== []) {
                    $success .= ' ' . implode(' ', $extra);
                }
            }
        }
    }
}

// [Dòng 169 - 175]: Lấy thông tin lịch khởi hành hiện đang được chỉnh sửa qua tham số GET 'edit'.
$editSched = null;
if (isset($_GET['edit'])) {
    $es = (int) $_GET['edit'];
    if ($es > 0) {
        $editSched = $conn->query("SELECT * FROM tbl_departure_schedule WHERE id = $es AND tour_id = $tour_id")->fetch_assoc();
    }
}

// [Dòng 177 - 185]: Xác định mã nhà xe đang được gán cho lịch chỉnh sửa (phục vụ lọc xe).
$editNhaXeId = 0;
if ($editSched && !empty($editSched['xe_id'])) {
    foreach ($xe_list as $x) {
        if ((int) $x['id'] === (int) $editSched['xe_id']) {
            $editNhaXeId = (int) $x['nha_xe_id'];
            break;
        }
    }
}

// [Dòng 187 - 194]: Phân nhóm danh sách các phương tiện (xe) theo mã nhà xe để truyền xuống JavaScript lọc trên giao diện.
$xe_by_nha = [];
foreach ($xe_list as $x) {
    $nid = (int) $x['nha_xe_id'];
    if (!isset($xe_by_nha[$nid])) {
        $xe_by_nha[$nid] = [];
    }
    $xe_by_nha[$nid][] = $x;
}

// [Dòng 196 - 202]: Lấy danh sách toàn bộ các ngày đã lên lịch cho tour hiện tại cùng các thông tin gán xe, nhà xe và đối tác điểm đến.
$schedules = $conn->query("SELECT lk.*, x.bien_so, x.so_ghe AS xe_so_ghe, nx.ten_nha_xe, dtd.ten_don_vi
    FROM tbl_departure_schedule lk
    LEFT JOIN tbl_vehicle x ON lk.xe_id = x.id
    LEFT JOIN tbl_transport_provider nx ON x.nha_xe_id = nx.id
    LEFT JOIN tbl_destination_partner dtd ON lk.doi_tac_diem_id = dtd.id
    WHERE lk.tour_id = $tour_id
    ORDER BY lk.ngay_khai_hanh")->fetch_all(MYSQLI_ASSOC);

// [Dòng 204 - 206]: Cấu hình tiêu đề trang quản trị, menu điều hướng và nạp layout bắt đầu layout-start.php.
$pageTitle = 'Lịch & xe — ' . ($tour['ten_tour'] ?? '');
$adminNav = 'tour-schedules';
require __DIR__ . '/includes/layout-start.php';
?>

            <style>
                .admin-container { max-width: 1000px; margin: 0 auto; }
                .card { background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 24px; margin-bottom: 24px; }
                .form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 14px; }
                @media (max-width: 720px) { .form-grid { grid-template-columns: 1fr; } }
                label { display: block; font-weight: 600; margin-bottom: 6px; font-size: 13px; }
                input, select, textarea { width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: var(--radius-sm); font-size: 14px; }
                table { width: 100%; border-collapse: collapse; font-size: 14px; }
                th, td { padding: 10px; text-align: left; border-bottom: 1px solid var(--border); vertical-align: top; }
                th { background: var(--bg); }
            </style>

            <div class="admin-container">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;margin-bottom:20px;">
                    <div>
                        <a href="tours.php" style="color:var(--primary);text-decoration:none;font-size:14px;">← Danh sách tour</a>
                        <h1 style="margin:8px 0 4px;font-size:22px;">Lịch khởi hành & phân xe</h1>
                        <p style="margin:0;color:var(--text-muted);"><?= sanitize($tour['ten_tour']) ?> <?= !empty($tour['Dest_Name']) ? '· ' . sanitize($tour['Dest_Name']) : '' ?></p>
                    </div>
                    <a href="tour-edit.php?id=<?= $tour_id ?>" class="btn-outline" style="padding:10px 16px;">Sửa nội dung tour</a>
                </div>

                <?php if ($dest_id === 0): ?>
                    <div class="card" style="background:#fff3cd;color:#856404;">Tour chưa gán điểm đến: danh sách đối tác hiển thị tất cả. Nên gán điểm đến trong «Sửa tour» để lọc đối tác phù hợp.</div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="card" style="background:#f8d7da;color:#721c24;"><?= sanitize($error) ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="card" style="background:#d4edda;color:#155724;"><?= sanitize($success) ?></div>
                <?php endif; ?>

                <div class="card" style="background: var(--bg); border-style: dashed; margin-bottom: 16px; font-size: 14px; line-height: 1.6; color: var(--text-muted);">
                    <strong style="color: var(--text);">Chốt lịch tự động:</strong> hết chỗ (0 chỗ trống) <em>hoặc</em> đến ngày chạy xe — lịch sẽ khóa, khách không đặt thêm. Có thể chốt tay bằng nút «Chốt» trên từng dòng.
                </div>

                <div class="card" style="background: #e8f6fc; border-color: #b8dce8; font-size: 14px; line-height: 1.65; color: #1a5276;">
                    <strong>Phân xe & thông báo:</strong> chọn <strong>nhà xe</strong> để lọc danh sách xe; chỉ nên chọn xe có <strong>số ghế ≥ số chỗ bán</strong> (các xe nhỏ hơn sẽ bị vô hiệu hóa). Sau khi lưu, có thể tick <strong>«Gửi email thông báo»</strong> để gửi tới email nhà xe / đối tác / HDV và tài khoản portal đã liên kết (cần cấu hình gửi mail trên máy chủ).
                </div>

                <div class="card">
                    <h2 style="margin:0 0 14px;font-size:17px;"><?= ($editSched && (int) ($editSched['da_chot'] ?? 0) === 0) ? 'Sửa lịch' : (($editSched && (int) ($editSched['da_chot'] ?? 0) !== 0) ? 'Xem lịch đã chốt' : 'Thêm lịch') ?></h2>
                    <?php if ($editSched && (int) ($editSched['da_chot'] ?? 0) !== 0): ?>
                        <p style="color:var(--text-muted);margin:0;">Lịch ngày <?= date('d/m/Y', strtotime($editSched['ngay_khai_hanh'])) ?> đã chốt<?= !empty($editSched['ngay_chot']) ? ' lúc ' . date('d/m/Y H:i', strtotime($editSched['ngay_chot'])) : '' ?>. Không chỉnh sửa được.</p>
                        <p style="margin-top:12px;"><a href="tour-schedules.php?id=<?= $tour_id ?>" class="btn-outline" style="padding:10px 16px;">Quay lại danh sách</a></p>
                    <?php else: ?>
                    <form method="post">
                        <?php if ($editSched): ?>
                            <input type="hidden" name="schedule_edit_id" value="<?= (int) $editSched['id'] ?>">
                        <?php endif; ?>
                        <div class="form-grid">
                            <div>
                                <label>Ngày chạy *</label>
                                <input type="date" name="ngay_khai_hanh" id="scheduleNgay" required value="<?= sanitize($editSched['ngay_khai_hanh'] ?? '') ?>">
                            </div>
                            <div>
                                <label>Số chỗ bán *</label>
                                <input type="number" name="so_cho_con" id="scheduleSoCho" min="1" max="500" required value="<?= (int) ($editSched['so_cho_con'] ?? 29) ?>">
                                <small style="display:block;margin-top:4px;color:var(--text-muted);font-weight:400;">Xe gán phải có số ghế ≥ số chỗ bán.</small>
                            </div>
                            <div>
                                <label>Giờ xuất phát (tùy chọn)</label>
                                <input type="text" name="gio_xuat_phat" placeholder="05:30" value="<?= sanitize($editSched['gio_xuat_phat'] ?? '') ?>">
                            </div>
                            <div>
                                <label>Lọc theo nhà xe</label>
                                <select id="filterNhaXe">
                                    <option value="0">— Tất cả nhà xe —</option>
                                    <?php foreach ($nha_list as $nh): ?>
                                        <option value="<?= (int) $nh['id'] ?>" <?= $editNhaXeId === (int) $nh['id'] ? 'selected' : '' ?>><?= sanitize($nh['ten_nha_xe']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div style="grid-column:1/-1;">
                                <label>Chọn xe (tùy chọn)</label>
                                <select name="xe_id" id="scheduleXeSelect">
                                    <option value="0" data-nha="0" data-ghe="0">— Chưa gán xe —</option>
                                    <?php foreach ($nha_list as $nh): ?>
                                        <?php
                                        $nid = (int) $nh['id'];
                                        $xes = $xe_by_nha[$nid] ?? [];
                                        if ($xes === []) {
                                            continue;
                                        }
                                        ?>
                                        <optgroup label="<?= sanitize($nh['ten_nha_xe']) ?>" data-nha-id="<?= $nid ?>">
                                            <?php foreach ($xes as $x): ?>
                                                <?php
                                                $ghe = (int) $x['so_ghe'];
                                                $sel = $editSched && (int) ($editSched['xe_id'] ?? 0) === (int) $x['id'] ? 'selected' : '';
                                                ?>
                                                <option value="<?= (int) $x['id'] ?>" data-nha="<?= $nid ?>" data-ghe="<?= $ghe ?>" <?= $sel ?>><?= sanitize($x['bien_so']) ?> — <?= $ghe ?> chỗ</option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label>Đối tác tại điểm đến (tùy chọn)</label>
                                <select name="doi_tac_diem_id">
                                    <option value="0">— Không —</option>
                                    <?php foreach ($partners as $p): ?>
                                        <?php $sel = $editSched && (int) ($editSched['doi_tac_diem_id'] ?? 0) === (int) $p['id'] ? 'selected' : ''; ?>
                                        <option value="<?= (int) $p['id'] ?>" <?= $sel ?>><?= sanitize($p['ten_don_vi']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label>Hướng dẫn viên — họ tên</label>
                                <input type="text" name="huong_dan_name" value="<?= sanitize($editSched['huong_dan_name'] ?? '') ?>" placeholder="Nguyễn Văn A">
                            </div>
                            <div>
                                <label>Hướng dẫn viên — điện thoại</label>
                                <input type="text" name="huong_dan_phone" value="<?= sanitize($editSched['huong_dan_phone'] ?? '') ?>">
                            </div>
                            <div>
                                <label>Hướng dẫn viên — email (nhận thông báo)</label>
                                <input type="email" name="huong_dan_email" value="<?= sanitize($editSched['huong_dan_email'] ?? '') ?>" placeholder="hdv@email.com">
                            </div>
                            <div style="grid-column:1/-1;">
                                <label>Điểm đón chính (tùy chọn)</label>
                                <textarea name="diem_don_chinh" rows="2" placeholder="VD: Bến Ninh Kiều, khách sạn X…"><?= sanitize($editSched['diem_don_chinh'] ?? '') ?></textarea>
                            </div>
                            <div style="grid-column:1/-1;">
                                <label style="display:flex;align-items:center;gap:8px;font-weight:500;cursor:pointer;">
                                    <input type="checkbox" name="gui_thong_bao" value="1" checked style="width:auto;">
                                    Sau khi lưu, gửi email thông báo phân công (khi đã chọn xe và có ít nhất một email nhận hợp lệ)
                                </label>
                            </div>
                        </div>
                        <div style="margin-top:14px;display:flex;gap:10px;">
                            <button type="submit" class="btn-primary" style="padding:10px 20px;">Lưu</button>
                            <?php if ($editSched): ?>
                                <a href="tour-schedules.php?id=<?= $tour_id ?>" class="btn-outline" style="padding:10px 20px;">Hủy sửa</a>
                            <?php endif; ?>
                        </div>
                        <script>
                        (function () {
                            var filter = document.getElementById('filterNhaXe');
                            var sel = document.getElementById('scheduleXeSelect');
                            var soCho = document.getElementById('scheduleSoCho');
                            if (!filter || !sel || !soCho) return;
                            function seats() {
                                var n = parseInt(soCho.value, 10);
                                return (isNaN(n) || n < 1) ? 0 : n;
                            }
                            function sync() {
                                var nha = parseInt(filter.value, 10) || 0;
                                var need = seats();
                                var groups = sel.querySelectorAll('optgroup');
                                for (var g = 0; g < groups.length; g++) {
                                    var gid = parseInt(groups[g].getAttribute('data-nha-id'), 10) || 0;
                                    groups[g].style.display = (nha === 0 || gid === nha) ? '' : 'none';
                                }
                                var opts = sel.querySelectorAll('option[data-ghe]');
                                for (var i = 0; i < opts.length; i++) {
                                    var o = opts[i];
                                    var ghe = parseInt(o.getAttribute('data-ghe'), 10) || 0;
                                    var on = parseInt(o.getAttribute('data-nha'), 10) || 0;
                                    var vis = (nha === 0 || on === nha);
                                    if (need > 0 && ghe > 0 && ghe < need) {
                                        o.disabled = true;
                                        o.title = 'Xe chỉ có ' + ghe + ' chỗ, nhỏ hơn số chỗ bán (' + need + ')';
                                    } else {
                                        o.disabled = false;
                                        o.title = '';
                                    }
                                    if (!vis) o.style.display = 'none';
                                    else o.style.display = '';
                                }
                                var cur = sel.options[sel.selectedIndex];
                                if (cur && cur.disabled) { sel.value = '0'; }
                            }
                            filter.addEventListener('change', sync);
                            soCho.addEventListener('input', sync);
                            soCho.addEventListener('change', sync);
                            sync();
                        })();
                        </script>
                    </form>
                    <?php endif; ?>
                </div>

                <div class="card">
                    <h2 style="margin:0 0 14px;font-size:17px;">Các ngày đã lên lịch</h2>
                    <?php if (count($schedules) === 0): ?>
                        <p style="color:var(--text-muted);">Chưa có lịch. Khách không thể chọn ngày trên website.</p>
                    <?php else: ?>
                        <div style="overflow-x:auto;">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Ngày</th>
                                        <th>Chỗ trống</th>
                                        <th>Trạng thái</th>
                                        <th>Xe</th>
                                        <th>Đối tác điểm</th>
                                        <th>HDV</th>
                                        <th>Đón / giờ</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($schedules as $s): ?>
                                        <tr>
                                            <td><strong><?= date('d/m/Y', strtotime($s['ngay_khai_hanh'])) ?></strong></td>
                                            <td><?= (int) $s['so_cho_con'] ?></td>
                                            <td>
                                                <?php if ((int) ($s['da_chot'] ?? 0) !== 0): ?>
                                                    <span style="background:#e8f4ec;color:#1e8449;padding:4px 10px;border-radius:20px;font-size:12px;font-weight:600;">Đã chốt</span>
                                                    <?php if (!empty($s['ngay_chot'])): ?>
                                                        <br><small style="color:var(--text-muted);"><?= date('d/m H:i', strtotime($s['ngay_chot'])) ?></small>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span style="background:#fff3cd;color:#856404;padding:4px 10px;border-radius:20px;font-size:12px;">Mở đặt</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= $s['bien_so'] ? sanitize($s['ten_nha_xe'] . ' · ' . $s['bien_so']) : '—' ?></td>
                                            <td><?= sanitize($s['ten_don_vi'] ?? '—') ?></td>
                                            <td>
                                                <?php if (!empty($s['huong_dan_name']) || !empty($s['huong_dan_phone'])): ?>
                                                    <?= sanitize(trim(($s['huong_dan_name'] ?? '') . ($s['huong_dan_phone'] ? ' · ' . $s['huong_dan_phone'] : ''))) ?>
                                                <?php else: ?>
                                                    —
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <small><?= sanitize($s['gio_xuat_phat'] ?? '') ?></small>
                                                <?php if (!empty($s['diem_don_chinh'])): ?>
                                                    <br><small style="color:var(--text-muted);"><?= nl2br(sanitize($s['diem_don_chinh'])) ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td style="white-space:nowrap;">
                                                <?php if ((int) ($s['da_chot'] ?? 0) === 0): ?>
                                                    <a href="?id=<?= $tour_id ?>&edit=<?= (int) $s['id'] ?>" style="color:var(--primary);">Sửa</a>
                                                    <?php if (!empty($s['xe_id'])): ?>
                                                        <a href="?id=<?= $tour_id ?>&action=notify&amp;sid=<?= (int) $s['id'] ?>" onclick="return confirm('Gửi lại email thông báo tới nhà xe / đối tác / HDV?');" style="color:#1a5276;margin-left:6px;font-size:13px;">Gửi TB</a>
                                                    <?php endif; ?>
                                                    <a href="?id=<?= $tour_id ?>&action=chot&sid=<?= (int) $s['id'] ?>" onclick="return confirm('Chốt lịch này? Khách sẽ không đặt thêm được.');" style="color:var(--accent-dark);margin-left:8px;">Chốt</a>
                                                    <a href="?id=<?= $tour_id ?>&action=delete&sid=<?= (int) $s['id'] ?>" onclick="return confirm('Xóa lịch này? Đơn đã gắn lịch có thể mất tham chiếu.');" style="color:#c0392b;margin-left:8px;">Xóa</a>
                                                <?php else: ?>
                                                    <a href="?id=<?= $tour_id ?>&edit=<?= (int) $s['id'] ?>" style="color:var(--text-muted);font-size:13px;">Xem</a>
                                                    <?php if (!empty($s['xe_id'])): ?>
                                                        <a href="?id=<?= $tour_id ?>&action=notify&amp;sid=<?= (int) $s['id'] ?>" onclick="return confirm('Gửi email thông báo?');" style="color:#1a5276;margin-left:8px;font-size:13px;">Gửi TB</a>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

<?php require __DIR__ . '/includes/layout-end.php'; ?>
