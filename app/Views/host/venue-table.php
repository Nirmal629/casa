<section class="panel p-4 venue-table-panel">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Event Venue</h4>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#venueModal">+ Create Venue</button>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>SL</th><th>Venue Name</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php $venueIndex = 1; while ($row = $hostVenues->fetch_assoc()): $isManaged = (int)($row['HOST_ID'] ?? 0) === $hostId; ?>
                <tr>
                    <td><?= $venueIndex++ ?></td>
                    <td><?= htmlspecialchars($row['NAME']) ?></td>
                    <td><?php if ($isManaged): ?><input type="checkbox" class="venue-toggle" <?= (int)($row['STATUS'] ?? 1) === 1 ? 'checked' : '' ?> data-venue-id="<?= (int)$row['ID'] ?>" role="switch" aria-label="Active status for <?= htmlspecialchars($row['NAME']) ?>"><?php else: ?><span class="badge bg-secondary">Shared</span><?php endif; ?></td>
                    <td><?php if ($isManaged): ?><button type="button" class="venue-action" data-venue-id="<?= (int)$row['ID'] ?>" data-venue-name="<?= htmlspecialchars($row['NAME'], ENT_QUOTES) ?>" aria-label="Edit <?= htmlspecialchars($row['NAME']) ?>"><i class="fa-solid fa-pen"></i></button><?php else: ?><span class="text-muted">—</span><?php endif; ?></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</section>

<div class="modal fade" id="venueModal" tabindex="-1" aria-labelledby="venueModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form method="post" action="../api/update_resource.php">
            <input type="hidden" name="resource" value="venue"><input type="hidden" name="action" value="create"><input type="hidden" name="id" value="0"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            <div class="modal-header"><h5 class="modal-title" id="venueModalLabel">Create Venue</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body"><label class="form-label" for="venueName">Venue name</label><input id="venueName" class="form-control" name="name" required></div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save Venue</button></div>
        </form>
    </div></div>
</div>

<style>
.venue-table-panel{background:#fff;border:1px solid #dce7f2;border-radius:18px;box-shadow:0 10px 30px #143b6410;padding:16px!important}.venue-table-panel th{background:#f1f6fc;color:#506b85;font-size:13px;padding:8px 12px}.venue-table-panel td{padding:7px 12px;border-color:#edf2f7;vertical-align:middle;font-size:14px;line-height:1.2}.venue-table-panel tbody tr:hover{background:#f7fbff}.venue-action{width:34px;height:34px;padding:0;border:1px solid #dbe6f3;border-radius:8px;background:#f2f7ff;color:#1265c9;margin:0 2px}.venue-action.delete{color:#c43b52;background:#fff4f6}.venue-toggle{appearance:none;width:43px;height:24px;border-radius:20px;background:#a1adbc;cursor:pointer;vertical-align:middle;position:relative}.venue-toggle:checked{background:#129a76}.venue-toggle:before{content:'';position:absolute;top:3px;left:3px;width:18px;height:18px;background:#fff;border-radius:50%}.venue-toggle:checked:before{left:22px}.venue-action:focus-visible,.venue-toggle:focus-visible{outline:3px solid #91c5ff}
</style>
<script>
document.addEventListener('DOMContentLoaded',()=>{const modal=document.getElementById('venueModal'),form=modal.querySelector('form'),id=form.elements.id,name=form.elements.name,title=document.getElementById('venueModalLabel');document.querySelectorAll('.venue-action').forEach(button=>{button.addEventListener('click',()=>{id.value=button.dataset.venueId;name.value=button.dataset.venueName;form.elements.action.value='update';title.textContent='Edit Venue';bootstrap.Modal.getOrCreateInstance(modal).show()});const del=button.cloneNode(false);del.className='venue-action delete';del.innerHTML='<i class="fa-solid fa-trash"></i>';del.title='Delete';del.addEventListener('click',()=>{if(confirm('Delete this venue?')){const f=document.createElement('form');f.method='post';f.action='../api/update_resource.php';f.innerHTML='<input name="resource" value="venue"><input name="action" value="delete"><input name="id" value="'+button.dataset.venueId+'"><input name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">';document.body.append(f);f.submit()}});button.after(del)});modal.addEventListener('hidden.bs.modal',()=>{id.value='0';name.value='';form.elements.action.value='create';title.textContent='Create Venue'});});
</script>
