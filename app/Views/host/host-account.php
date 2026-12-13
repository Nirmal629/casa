<?php
use App\Config\Database;
$pdo = Database::getPdo();
$conn = Database::getMysqli();

include __DIR__ . '/../layouts/header/inner-header.php';

$userRole = strtolower(trim((string) ($_SESSION['usertype'] ?? '')));
if ($userRole !== 'host' && $userRole !== 'trainer') {
    header('Location: /');
    exit;
}

$hostId = (int) ($_SESSION['user_id'] ?? 0);
$birdieStmt = $conn->prepare('SELECT ID,BIRDIE_NAME,BIRDIE_COST,BIRDIE_PRICE,STATUS FROM ca_birdie WHERE HOST_ID=? ORDER BY ID ASC');
$birdieStmt->bind_param('i', $hostId);
$birdieStmt->execute();
$hostBirdieRows = $birdieStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$hostBirdie = $hostBirdieRows[0] ?? [];
$hostBirdieRows = array_values(array_filter($hostBirdieRows, static fn($row) => (int) $row['STATUS'] !== 3));
foreach ($hostBirdieRows as &$birdieRow) {
    $birdieRow['STATUS'] = (int) $birdieRow['STATUS'] === 1 ? 'Active' : 'Inactive';
}
unset($birdieRow);
$resourceTab = $_GET['resource'] ?? 'account';
$resourceMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resource_action'])) {
    $action = $_POST['resource_action'];
    $id = (int) ($_POST['id'] ?? 0);
    if (in_array($action, ['venue_delete', 'category_delete'], true) && $id > 0) {
        $table = $action === 'venue_delete' ? 'ca_venue' : 'ca_event_category';
        $stmt = $conn->prepare("UPDATE {$table} SET STATUS=3 WHERE ID=? AND HOST_ID=?");
        $stmt->bind_param('ii', $id, $hostId);
        $stmt->execute();
        $resourceMessage = 'Resource deleted.';
        $resourceTab = $action === 'venue_delete' ? 'venue' : 'category';
    } elseif (in_array($action, ['venue_toggle', 'category_toggle'], true) && $id > 0) {
        $table = $action === 'venue_toggle' ? 'ca_venue' : 'ca_event_category';
        $status = (int) ($_POST['status'] ?? 0) === 1 ? 1 : 0;
        $stmt = $conn->prepare("UPDATE {$table} SET STATUS=? WHERE ID=? AND HOST_ID=? AND STATUS<>3");
        $stmt->bind_param('iii', $status, $id, $hostId);
        $stmt->execute();
        $resourceTab = $action === 'venue_toggle' ? 'venue' : 'category';
    } elseif ($action === 'description') {
        $value = trim($_POST['description'] ?? '');
        $stmt = $conn->prepare('SELECT ID FROM ca_description WHERE HOST_ID = ? LIMIT 1');
        $stmt->bind_param('i', $hostId);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();
        if ($existing) {
            $stmt = $conn->prepare('UPDATE ca_description SET DESCRIPTION=? WHERE ID=? AND HOST_ID=?');
            $stmt->bind_param('sii', $value, $existing['ID'], $hostId);
        } else {
            $stmt = $conn->prepare('INSERT INTO ca_description (DESCRIPTION,HOST_ID) VALUES (?,?)');
            $stmt->bind_param('si', $value, $hostId);
        }
        $stmt->execute();
        $resourceMessage = 'Event description saved.';
        $resourceTab = 'description';
    } elseif (in_array($action, ['category', 'venue'], true) && trim($_POST['name'] ?? '') !== '') {
        $name = trim($_POST['name']);
        $table = $action === 'category' ? 'ca_event_category' : 'ca_venue';
        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE {$table} SET NAME=? WHERE ID=? AND HOST_ID=?");
            $stmt->bind_param('sii', $name, $id, $hostId);
        } else {
            $stmt = $conn->prepare("INSERT INTO {$table} (NAME,HOST_ID) VALUES (?,?)");
            $stmt->bind_param('si', $name, $hostId);
        }
        $stmt->execute();
        $resourceMessage = ucfirst($action) . ' saved.';
        $resourceTab = $action;
    }
}
$hostDescription = '';
$descStmt = $conn->prepare('SELECT DESCRIPTION FROM ca_description WHERE HOST_ID=? LIMIT 1');
if ($descStmt instanceof mysqli_stmt) {
    $descStmt->bind_param('i', $hostId);
    $descStmt->execute();
    $hostDescription = $descStmt->get_result()->fetch_assoc()['DESCRIPTION'] ?? '';
} else {
    error_log('[Host account] Unable to load ca_description for host: ' . $conn->error);
}
$catStmt = $conn->prepare('SELECT ID,NAME,HOST_ID,STATUS FROM ca_event_category WHERE (HOST_ID IS NULL OR HOST_ID=?) AND STATUS<>3 ORDER BY NAME');
$catStmt->bind_param('i', $hostId);
$catStmt->execute();
$hostCategories = $catStmt->get_result();
$venueStmt = $conn->prepare('SELECT ID,NAME,HOST_ID,STATUS FROM ca_venue WHERE (HOST_ID IS NULL OR HOST_ID=?) AND STATUS<>3 ORDER BY NAME');
$venueStmt->bind_param('i', $hostId);
$venueStmt->execute();
$hostVenues = $venueStmt->get_result();

?>

<link rel="stylesheet" href="../app/Views/css/host/dashboard.css">
<style>
    .host-resource-tabs {
        display: flex;
        gap: 8px;
        padding: 7px;
        margin: 0 0 28px;
        border: 1px solid #dbe5f0;
        border-radius: 16px;
        background: linear-gradient(135deg, #f8fbff, #eef5fb);
        box-shadow: 0 8px 24px rgba(15, 53, 87, .06);
        overflow-x: auto;
    }

    .host-resource-tabs .nav-link {
        flex: 1 0 auto;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        min-height: 48px;
        padding: 0 20px;
        border: 0;
        border-radius: 11px;
        color: #58708a;
        font-weight: 600;
        letter-spacing: .01em;
        transition: transform .2s ease, background .2s ease, color .2s ease, box-shadow .2s ease;
        white-space: nowrap;
    }

    .host-resource-tabs .nav-link:hover {
        color: #073b63;
        background: #fff;
        transform: translateY(-1px);
    }

    .host-resource-tabs .nav-link.active {
        color: #fff;
        background: linear-gradient(135deg, #075985, #0d6efd);
        box-shadow: 0 7px 16px rgba(13, 110, 253, .25);
    }

    .host-resource-tabs .tab-icon {
        display: inline-grid;
        place-items: center;
        width: 27px;
        height: 27px;
        border-radius: 8px;
        background: rgba(255, 255, 255, .7);
        color: #0d6efd;
        font-size: .82rem;
    }

    .host-resource-tabs .active .tab-icon {
        background: rgba(255, 255, 255, .18);
        color: #fff;
    }

    @media (max-width:640px) {
        .host-resource-tabs {
            border-radius: 13px;
            margin-bottom: 20px;
        }

        .host-resource-tabs .nav-link {
            min-height: 44px;
            padding: 0 14px;
            font-size: .86rem;
        }
    }
</style>

<!----Host Account Section------>
<section class="bothSide_gap">
    <div class="cust_container">
        <div class="host-resource-tabs" role="tablist" aria-label="Host settings sections">
            <a class="nav-link <?= $resourceTab === 'account' ? 'active' : '' ?>" href="?resource=account"><span
                    class="tab-icon"><i class="fa-solid fa-user-gear"></i></span>Edit My Account</a>
            <a class="nav-link <?= $resourceTab === 'description' ? 'active' : '' ?>" href="?resource=description"><span
                    class="tab-icon"><i class="fa-solid fa-align-left"></i></span>Event Description</a>
            <a class="nav-link <?= $resourceTab === 'category' ? 'active' : '' ?>" href="?resource=category"><span
                    class="tab-icon"><i class="fa-solid fa-layer-group"></i></span>Event Category</a>
            <a class="nav-link <?= $resourceTab === 'venue' ? 'active' : '' ?>" href="?resource=venue"><span
                    class="tab-icon"><i class="fa-solid fa-location-dot"></i></span>Event Venue</a>
            <a class="nav-link <?= $resourceTab === 'birdie' ? 'active' : '' ?>" href="?resource=birdie"><span
                    class="tab-icon"><i class="fa-solid fa-feather-pointed"></i></span>Birdie Management</a>
        </div>

        <?php if ($resourceMessage): ?>
            <div class="alert alert-success"><?= htmlspecialchars($resourceMessage) ?></div><?php endif; ?>
        <?php if ($resourceTab === 'description'): ?>
            <section class="panel p-4">
                <h4>Event Description</h4>
                <form method="post" action="../api/update_resource.php"><input type="hidden" name="resource" value="description"><input type="hidden" name="action" value="description"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>"><textarea
                        class="form-control" name="description" rows="10"
                        required><?= htmlspecialchars($hostDescription) ?></textarea><button
                        class="btn btn-primary mt-3">Save Description</button></form>
            </section>
        <?php elseif ($resourceTab === 'birdie_old'): ?>
            <section class="panel p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4>Birdie Management</h4><button class="btn btn-primary" data-bs-toggle="modal"
                        data-bs-target="#birdieCreateModal">+ Create Birdie</button>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>SL</th>
                                <th>Birdie Name</th>
                                <th>Buying Price</th>
                                <th>Selling Price</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>1</td>
                                <td><?= htmlspecialchars($hostBirdie['BIRDIE_NAME'] ?? '—') ?></td>
                                <td>$<?= number_format((float) ($hostBirdie['BIRDIE_COST'] ?? 0), 2) ?></td>
                                <td>$<?= number_format((float) ($hostBirdie['BIRDIE_PRICE'] ?? 0), 2) ?></td>
                                <td><span class="badge bg-success">Active</span></td>
                                <td><a class="btn btn-sm btn-outline-primary" href="#birdieCreateModal">Edit</a></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
            <div class="modal fade" id="birdieCreateModal" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <form method="post" action="../api/update_birdie.php"><input type="hidden" name="csrf_token"
                                value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                            <div class="modal-header">
                                <h5 class="modal-title">Create Birdie</h5><button type="button" class="btn-close"
                                    data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body"><input class="form-control mb-3" name="birdie_name"
                                    placeholder="Birdie name" required><input class="form-control mb-3" type="number"
                                    step="0.01" name="birdie_cost" placeholder="Buying price" required><input
                                    class="form-control mb-3" type="number" step="0.01" name="birdie_price"
                                    placeholder="Selling price" required><select class="form-select" name="status">
                                    <option>Active</option>
                                    <option>Inactive</option>
                                </select></div>
                            <div class="modal-footer"><button class="btn btn-primary">Save Birdie</button></div>
                        </form>
                    </div>
                </div>
            </div>
            <?php if ($resourceTab === 'birdie' && count($hostBirdieRows) > 1): ?>
                <script>document.addEventListener('DOMContentLoaded', function () { const b = document.querySelector('.birdie-crud tbody'); if (!b) return; const rows = <?= json_encode($hostBirdieRows, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>; b.innerHTML = ''; rows.forEach((r, i) => { const t = document.createElement('tr'); t.innerHTML = '<td>' + (i + 1) + '</td><td>' + r.BIRDIE_NAME + '</td><td>$' + Number(r.BIRDIE_COST).toFixed(2) + '</td><td>$' + Number(r.BIRDIE_PRICE).toFixed(2) + '</td><td><span class="badge bg-success">' + (r.STATUS || 'Active') + '</span></td><td>Edit</td>'; b.appendChild(t); }); });</script>
            <?php endif; ?>
        <?php elseif ($resourceTab === 'venue'): include __DIR__ . '/venue-table.php'; ?>
        <?php elseif ($resourceTab === 'category'): include __DIR__ . '/category-table.php'; ?>
        <?php elseif ($resourceTab === 'birdie'):
            include __DIR__ . '/birdie-table.php'; ?>
        <?php else: ?>

            <?php include __DIR__ . "/host-club-settings.php"; ?>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . "/../layouts/footer/footer.php"; ?>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        document.addEventListener('click', event => {
            const button = event.target.closest('.venue-action.delete,.category-action.delete');
            if (!button) return;
            event.preventDefault(); event.stopImmediatePropagation();
            if (!confirm('Delete this resource?')) return;
            const resource = button.classList.contains('venue-action') ? 'venue' : 'category';
            const id = button.dataset.venueId || button.dataset.categoryId;
            const form = document.createElement('form'); form.method = 'post'; form.action = '../api/update_resource.php';
            form.innerHTML = '<input name="resource" value="' + resource + '"><input name="action" value="delete"><input name="id" value="' + id + '"><input name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES) ?>">';
            document.body.append(form); form.submit();
        }, true);
        document.addEventListener('submit', event => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || !form.elements.resource_action || !form.elements.id || form.elements.id.value === '0') return;
            if (!['venue', 'category'].includes(form.elements.resource_action.value)) return;
            event.preventDefault();
            form.action = '../api/update_resource.php';
            const resource = form.elements.resource_action.value; form.insertAdjacentHTML('beforeend', '<input type="hidden" name="resource" value="' + resource + '"><input type="hidden" name="action" value="update"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES) ?>">');
            form.submit();
        }, true);
        document.querySelectorAll('.venue-toggle,.category-toggle').forEach(toggle => toggle.addEventListener('change', async () => {
            const resource = toggle.classList.contains('venue-toggle') ? 'venue' : 'category';
            const id = toggle.dataset.venueId || toggle.dataset.categoryId;
            const nextStatus = toggle.checked ? 1 : 0; toggle.disabled = true;
            try { const response = await fetch('../api/update_resource.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: new URLSearchParams({ resource, action: 'status', id, status: String(nextStatus), csrf_token: '<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES) ?>' }) }); if (!response.ok) throw new Error('Status update failed'); } catch (error) { toggle.checked = !toggle.checked; } finally { toggle.disabled = false; }
        }));
    });
</script>
