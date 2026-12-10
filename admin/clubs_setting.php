<?php
include('dbConnection.php');
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $clubId = (int)($_POST['club_id'] ?? 0);
    $status = ($_POST['status'] ?? '') === 'Active' ? 'Active' : 'Inactive';
    if ($clubId > 0) {
        $stmt = $conn->prepare('UPDATE ca_clubs SET status = ?, updated_at = NOW() WHERE id = ?');
        $stmt->bind_param('si', $status, $clubId);
        $stmt->execute();
        $message = $stmt->affected_rows >= 0 ? 'Club status updated successfully.' : 'Unable to update club status.';
    }
}
$clubs = $conn->query("SELECT id, club_name, host_id, join_type, status, updated_at FROM ca_clubs ORDER BY club_name ASC");
include('header.php'); include('sidebar.php');
?>
<section role="main" class="content-body">
  <header class="page-header"><h2>Clubs Settings</h2><div class="right-wrapper pull-right"><ol class="breadcrumbs"><li><a href="dashboard.php"><i class="fa fa-home"></i></a></li><li><span>Clubs Settings</span></li></ol></div></header>
  <?php if ($message): ?><div class="alert alert-info"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
  <section class="panel"><header class="panel-heading"><h2 class="panel-title">Club Status</h2><p class="text-muted" style="margin:6px 0 0">Enable or disable clubs for player visibility.</p></header>
    <div class="panel-body"><div class="table-responsive"><table class="table table-bordered table-striped"><thead><tr><th>Club</th><th>Host ID</th><th>Type</th><th>Status</th><th>Action</th></tr></thead><tbody>
    <?php while ($club = $clubs->fetch_assoc()): $active = strtolower((string)$club['status']) === 'active'; ?><tr><td><strong><?php echo htmlspecialchars($club['club_name'] ?: 'Unnamed club'); ?></strong></td><td><?php echo (int)$club['host_id']; ?></td><td><?php echo htmlspecialchars($club['join_type'] ?: '-'); ?></td><td><span class="label label-<?php echo $active ? 'success' : 'default'; ?>"><?php echo $active ? 'Active' : 'Inactive'; ?></span></td><td><form method="post" style="margin:0"><input type="hidden" name="club_id" value="<?php echo (int)$club['id']; ?>"><input type="hidden" name="status" value="<?php echo $active ? 'Inactive' : 'Active'; ?>"><button class="btn btn-xs <?php echo $active ? 'btn-warning' : 'btn-success'; ?>" type="submit"><?php echo $active ? 'Disable' : 'Enable'; ?></button></form></td></tr><?php endwhile; ?>
    </tbody></table></div></div>
  </section>
</section>
<?php include('footer.php'); ?>
