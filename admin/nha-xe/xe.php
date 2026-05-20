<?php
require_once __DIR__ . '/../../includes/config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/dang-nhap.php?redirect=' . rawurlencode('admin/nha-xe/xe.php'));
}

$conn = getConnection();
$error = '';
$success = '';
$filter_nha = (int) ($_GET['nha_xe_id'] ?? 0);

if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    if ($id > 0) {
        $conn->query("UPDATE xe SET trang_thai = 'inactive' WHERE id = $id");
    }
    $red = 'xe.php' . ($filter_nha > 0 ? '?nha_xe_id=' . $filter_nha : '');
    header('Location: ' . $red);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nha_xe_id = (int) ($_POST['nha_xe_id'] ?? 0);
    $bien = trim((string) ($_POST['bien_so'] ?? ''));
    $loai = trim((string) ($_POST['ten_loai_xe'] ?? ''));
    $so_ghe = max(1, (int) ($_POST['so_ghe'] ?? 29));
    $edit_id = (int) ($_POST['edit_id'] ?? 0);

    if ($nha_xe_id <= 0 || $bien === '') {
        $error = 'Chọn nhà xe và nhập biển số.';
    } else {
        $bien_e = $conn->real_escape_string($bien);
        $loai_e = $conn->real_escape_string($loai);
        if ($edit_id > 0) {
            $conn->query("UPDATE xe SET nha_xe_id=$nha_xe_id, bien_so='$bien_e', ten_loai_xe='$loai_e', so_ghe=$so_ghe WHERE id=$edit_id");
            $success = 'Đã cập nhật xe.';
        } else {
            $conn->query("INSERT INTO xe (nha_xe_id, bien_so, ten_loai_xe, so_ghe) VALUES ($nha_xe_id, '$bien_e', '$loai_e', $so_ghe)");
            $success = 'Đã thêm xe.';
        }
    }
}

$editRow = null;
if (isset($_GET['edit'])) {
    $eid = (int) $_GET['edit'];
    if ($eid > 0) {
        $editRow = $conn->query("SELECT * FROM xe WHERE id = $eid")->fetch_assoc();
        if ($editRow) {
            $filter_nha = (int) $editRow['nha_xe_id'];
        }
    }
}

$nha_list = $conn->query("SELECT id, ten_nha_xe FROM nha_xe WHERE trang_thai = 'active' ORDER BY ten_nha_xe")->fetch_all(MYSQLI_ASSOC);
$where = "x.trang_thai = 'active'";
if ($filter_nha > 0) {
    $where .= " AND x.nha_xe_id = $filter_nha";
}
$rows = $conn->query("SELECT x.*, nx.ten_nha_xe FROM xe x JOIN nha_xe nx ON x.nha_xe_id = nx.id WHERE $where ORDER BY nx.ten_nha_xe, x.bien_so")->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Danh sách xe';
$adminApp = 'transport';
$adminNav = 'xe';
require __DIR__ . '/../includes/layout-start.php';
?>

            <style>
                .admin-container { max-width: 960px; margin: 0 auto; }
                .card { background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 24px; margin-bottom: 24px; }
                .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
                label { display: block; font-weight: 600; margin-bottom: 6px; font-size: 14px; }
                input, select { width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: var(--radius-sm); font-size: 14px; }
                table { width: 100%; border-collapse: collapse; }
                th, td { padding: 12px; text-align: left; border-bottom: 1px solid var(--border); font-size: 14px; }
                th { background: var(--bg); }
            </style>

            <div class="admin-container">
                <div style="margin-bottom:20px;">
                    <a href="<?= SITE_URL ?>/admin/nha-xe/index.php" style="color:var(--primary);font-size:14px;text-decoration:none;">← Trang chủ nhà xe</a>
                </div>
                <h1 style="margin-bottom: 8px;">Danh sách xe</h1>
                <p style="color: var(--text-muted); margin-bottom: 20px;">Số ghế dùng để giới hạn chỗ bán trên từng lịch chạy.</p>

                <?php if ($error): ?>
                    <div class="card" style="background:#f8d7da;color:#721c24;"><?= sanitize($error) ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="card" style="background:#d4edda;color:#155724;"><?= sanitize($success) ?></div>
                <?php endif; ?>

                <div class="card">
                    <h2 style="margin:0 0 16px;font-size:18px;"><?= $editRow ? 'Sửa xe' : 'Thêm xe' ?></h2>
                    <form method="post">
                        <?php if ($editRow): ?>
                            <input type="hidden" name="edit_id" value="<?= (int) $editRow['id'] ?>">
                        <?php endif; ?>
                        <div class="form-grid">
                            <div>
                                <label>Nhà xe *</label>
                                <select name="nha_xe_id" required>
                                    <?php foreach ($nha_list as $nx): ?>
                                        <?php $sel = ($editRow ? (int) $editRow['nha_xe_id'] : $filter_nha) === (int) $nx['id'] ? 'selected' : ''; ?>
                                        <option value="<?= (int) $nx['id'] ?>" <?= $sel ?>><?= sanitize($nx['ten_nha_xe']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label>Biển số *</label>
                                <input type="text" name="bien_so" required value="<?= sanitize($editRow['bien_so'] ?? '') ?>" placeholder="51B-12345">
                            </div>
                            <div>
                                <label>Loại xe / ghi chú ngắn</label>
                                <input type="text" name="ten_loai_xe" value="<?= sanitize($editRow['ten_loai_xe'] ?? '') ?>" placeholder="45 chỗ VIP">
                            </div>
                            <div>
                                <label>Số chỗ (ghế) *</label>
                                <input type="number" name="so_ghe" min="1" max="200" value="<?= (int) ($editRow['so_ghe'] ?? 29) ?>">
                            </div>
                        </div>
                        <div style="margin-top:16px;display:flex;gap:10px;">
                            <button type="submit" class="btn-primary" style="padding:10px 20px;">Lưu</button>
                            <?php if ($editRow): ?>
                                <a href="xe.php<?= $filter_nha ? '?nha_xe_id=' . $filter_nha : '' ?>" class="btn-outline" style="padding:10px 20px;">Hủy sửa</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>

                <?php if (count($nha_list) > 0): ?>
                    <p style="margin-bottom:12px;font-size:14px;">
                        Lọc:
                        <a href="xe.php" style="color:var(--primary);margin-right:10px;">Tất cả</a>
                        <?php foreach ($nha_list as $nx): ?>
                            <a href="?nha_xe_id=<?= (int) $nx['id'] ?>" style="color:var(--primary);margin-right:10px;<?= $filter_nha === (int) $nx['id'] ? 'font-weight:700;' : '' ?>"><?= sanitize($nx['ten_nha_xe']) ?></a>
                        <?php endforeach; ?>
                    </p>
                <?php endif; ?>

                <div class="card">
                    <h2 style="margin:0 0 16px;font-size:18px;">Xe đang hoạt động</h2>
                    <?php if (count($rows) === 0): ?>
                        <p style="color:var(--text-muted);">Chưa có xe. Thêm nhà xe trước nếu danh sách trống.</p>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr><th>Nhà xe</th><th>Biển số</th><th>Loại</th><th>Số ghế</th><th></th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rows as $r): ?>
                                    <tr>
                                        <td><?= sanitize($r['ten_nha_xe']) ?></td>
                                        <td><strong><?= sanitize($r['bien_so']) ?></strong></td>
                                        <td><?= sanitize($r['ten_loai_xe'] ?? '') ?></td>
                                        <td><?= (int) $r['so_ghe'] ?></td>
                                        <td style="text-align:right;">
                                            <a href="?edit=<?= (int) $r['id'] ?>" style="color:var(--primary);margin-right:8px;">Sửa</a>
                                            <a href="?action=delete&id=<?= (int) $r['id'] ?><?= $filter_nha ? '&nha_xe_id=' . $filter_nha : '' ?>" onclick="return confirm('Ẩn xe này?');" style="color:#c0392b;">Ẩn</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>

<?php require __DIR__ . '/../includes/layout-end.php'; ?>
