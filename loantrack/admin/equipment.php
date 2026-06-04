<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
requireAdmin();
$pageTitle = 'Equipment Management';
$msg = $err = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $name    = trim($_POST['equipment_name'] ?? '');
        $cat     = $_POST['category'] ?? '';
        $desc    = trim($_POST['description'] ?? '');
        $status  = $_POST['status'] ?? 'Available';
        $code    = trim($_POST['asset_code'] ?? '');
        $next    = $_POST['next_available_date'] ?: null;
        $barcode = trim($_POST['barcode'] ?? '1') ?: '1';

        if (!$name || !$cat) {
            $err = 'Name and category are required.';
        } elseif ($action === 'add') {
            $stmt = $conn->prepare("INSERT INTO equipment (equipment_name,category,description,status,next_available_date,asset_code,barcode) VALUES (?,?,?,?,?,?,?)");
            $stmt->bind_param('sssssss', $name, $cat, $desc, $status, $next, $code, $barcode);
            $stmt->execute() ? $msg = "Equipment '$name' added successfully." : $err = $conn->error;
        } else {
            $id = (int)$_POST['eq_id'];
            $stmt = $conn->prepare("UPDATE equipment SET equipment_name=?,category=?,description=?,status=?,next_available_date=?,asset_code=?,barcode=? WHERE id=?");
            $stmt->bind_param('sssssssi', $name, $cat, $desc, $status, $next, $code, $barcode, $id);
            $stmt->execute() ? $msg = "Equipment updated." : $err = $conn->error;
        }
    }

    if ($action === 'delete') {
        $id = (int)$_POST['eq_id'];
        $conn->query("DELETE FROM equipment WHERE id=$id");
        $msg = 'Equipment deleted.';
    }
}

$categories = ['PC','Laptop','Projector','Controller','Games Console','Other'];
$statuses   = ['Available','Pending Approval','Booked','In Disinfection','Unavailable'];
$statusFilter = $_GET['status'] ?? '';
$allowedStatuses = ['Available','Pending Approval','Booked','In Disinfection','Unavailable'];
$statusWhere = ($statusFilter && in_array($statusFilter, $allowedStatuses))
    ? "WHERE status='" . $conn->real_escape_string($statusFilter) . "'"
    : '';
$equipment = $conn->query("SELECT * FROM equipment $statusWhere ORDER BY category, equipment_name");

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header page-header-row">
    <div>
        <h1 class="page-title">Equipment Management</h1>
        <p class="page-subtitle">Add, edit, and manage all equipment in the system.</p>
    </div>
    <button class="btn btn-primary" onclick="openModal('modal-add')">+ Add Equipment</button>
</div>

<?php if ($msg): ?><div class="alert alert-success">✓ <?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-error">⚠ <?= htmlspecialchars($err) ?></div><?php endif; ?>

<!-- Filter bar -->
<div class="filter-bar">
    <input type="text" id="search_input" placeholder="Search equipment...">
    <select id="cat_filter">
        <option value="">All Categories</option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= $c ?>"><?= $c ?></option>
        <?php endforeach; ?>
    </select>
    <select onchange="window.location='?status='+this.value" style="width:auto;">
        <option value="">All Statuses</option>
        <?php foreach ($allowedStatuses as $s): ?>
            <option value="<?= $s ?>" <?= $statusFilter===$s ? 'selected':'' ?>><?= $s ?></option>
        <?php endforeach; ?>
    </select>
</div>
<?php if ($statusFilter): ?>
<div class="alert alert-info" style="margin-bottom:12px">
    Showing: <strong><?= htmlspecialchars($statusFilter) ?></strong> items only.
    <a href="<?= BASE_URL ?>admin/equipment.php" style="margin-left:8px;color:inherit;font-weight:700">Clear filter</a>
</div>
<?php endif; ?>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Category</th>
                <th>Asset Code</th>
                <th>Status</th>
                <th>Next Available</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php while ($eq = $equipment->fetch_assoc()): ?>
            <tr data-name="<?= htmlspecialchars($eq['equipment_name']) ?>" data-category="<?= $eq['category'] ?>">
                <td class="td-mono"><?= $eq['id'] ?></td>
                <td>
                    <strong><?= htmlspecialchars($eq['equipment_name']) ?></strong>
                    <?php if ($eq['description']): ?>
                        <br><span style="font-size:12px;color:var(--text3)"><?= htmlspecialchars(substr($eq['description'],0,60)) ?>…</span>
                    <?php endif; ?>
                </td>
                <td><span class="equip-category"><?= $eq['category'] ?></span></td>
                <td class="td-mono"><?= htmlspecialchars($eq['asset_code']) ?></td>
                <td><?= statusBadge($eq['status']) ?></td>
                <td class="td-mono"><?= $eq['next_available_date'] ?: '—' ?></td>
                <td>
                    <button class="btn btn-secondary btn-sm"
                        onclick="editEquipment(<?= htmlspecialchars(json_encode($eq)) ?>)">✏ Edit</button>
                    <form method="POST" style="display:inline" onsubmit="return confirmAction('Delete this equipment?')">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="eq_id" value="<?= $eq['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm">🗑 Delete</button>
                    </form>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- Add Modal -->
<div class="modal-overlay" id="modal-add">
    <div class="modal">
        <button class="modal-close" onclick="closeModal('modal-add')">✕</button>
        <h3>Add New Equipment</h3>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="form-group">
                <label>Equipment Name *</label>
                <input type="text" name="equipment_name" required placeholder="e.g. Dell Latitude 5520">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Category *</label>
                    <select name="category" required>
                        <?php foreach ($categories as $c): ?><option value="<?= $c ?>"><?= $c ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <?php foreach ($statuses as $s): ?><option value="<?= $s ?>"><?= $s ?></option><?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" placeholder="Brief description of the equipment..."></textarea>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Asset Code</label>
                    <input type="text" name="asset_code" placeholder="NCG-LAP-001">
                </div>
                <div class="form-group">
                    <label>Barcode</label>
                    <input type="text" name="barcode" placeholder="e.g. 1" value="1">
                    <p class="form-hint">Default is 1 for demo.</p>
                </div>
            </div>
            <div class="form-group">
                <label>Next Available Date</label>
                <input type="date" name="next_available_date">
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">Add Equipment</button>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal-overlay" id="modal-edit">
    <div class="modal">
        <button class="modal-close" onclick="closeModal('modal-edit')">✕</button>
        <h3>Edit Equipment</h3>
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="eq_id" id="edit_id">
            <div class="form-group">
                <label>Equipment Name *</label>
                <input type="text" name="equipment_name" id="edit_name" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Category *</label>
                    <select name="category" id="edit_category">
                        <?php foreach ($categories as $c): ?><option value="<?= $c ?>"><?= $c ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="edit_status">
                        <?php foreach ($statuses as $s): ?><option value="<?= $s ?>"><?= $s ?></option><?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" id="edit_description"></textarea>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Asset Code</label>
                    <input type="text" name="asset_code" id="edit_asset_code">
                </div>
                <div class="form-group">
                    <label>Barcode</label>
                    <input type="text" name="barcode" id="edit_barcode" placeholder="e.g. 1">
                    <p class="form-hint">Default is 1 for demo.</p>
                </div>
            </div>
            <div class="form-group">
                <label>Next Available Date</label>
                <input type="date" name="next_available_date" id="edit_next_date">
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">Save Changes</button>
        </form>
    </div>
</div>

<script>
function editEquipment(eq) {
    document.getElementById('edit_id').value = eq.id;
    document.getElementById('edit_name').value = eq.equipment_name;
    document.getElementById('edit_category').value = eq.category;
    document.getElementById('edit_status').value = eq.status;
    document.getElementById('edit_description').value = eq.description || '';
    document.getElementById('edit_asset_code').value = eq.asset_code || '';
    document.getElementById('edit_barcode').value = eq.barcode || '1';
    document.getElementById('edit_next_date').value = eq.next_available_date || '';
    openModal('modal-edit');
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
