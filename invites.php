<?php
require_once __DIR__ . '/../includes/layout.php';
require_login('admin');
$pdo = pdo();

if (is_post()) {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $code = trim((string)($_POST['code'] ?? ''));
        $expires = datetime_local_to_mysql($_POST['expires_at'] ?? null);
        if ($code === '') {
            $code = strtoupper(bin2hex(random_bytes(4))) . '-' . date('Ymd');
        }
        $stmt = $pdo->prepare("INSERT INTO admin_invites (code, expires_at) VALUES (?, ?)");
        $stmt->execute([$code, $expires]);
        flash('success', 'Invitation code created.');
        redirect('admin/invites.php');
    }
    if ($action === 'delete') {
        $pdo->prepare("DELETE FROM admin_invites WHERE id=?")->execute([(int)$_POST['id']]);
        flash('success', 'Invitation code removed.');
        redirect('admin/invites.php');
    }
}

$codes = $pdo->query("
    SELECT ai.*, u.full_name AS used_by_name
    FROM admin_invites ai
    LEFT JOIN users u ON u.id = ai.used_by
    ORDER BY ai.id DESC
")->fetchAll();

render_layout_start('Invite Codes', 'invites');
?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="panel-card p-3">
      <h5 class="mb-3">Create Invite Code</h5>
      <form method="post" class="row g-3">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="col-12">
          <label class="form-label">Custom Code (optional)</label>
          <input type="text" name="code" class="form-control" placeholder="Leave blank to auto-generate">
        </div>
        <div class="col-12">
          <label class="form-label">Expires At (optional)</label>
          <input type="datetime-local" name="expires_at" class="form-control">
        </div>
        <div class="col-12">
          <button class="btn btn-primary w-100">Create Code</button>
        </div>
      </form>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="panel-card p-3">
      <h5 class="mb-3">Existing Codes</h5>
      <div class="table-responsive">
        <table class="table table-hover align-middle" data-datatable>
          <thead><tr><th>#</th><th>Code</th><th>Status</th><th>Used By</th><th>Expires</th><th class="no-print">Action</th></tr></thead>
          <tbody>
            <?php foreach ($codes as $i => $c): ?>
              <tr>
                <td><?= $i + 1 ?></td>
                <td><code><?= e($c['code']) ?></code></td>
                <td><?= (int)$c['is_used'] ? '<span class="badge bg-success">Used</span>' : '<span class="badge bg-secondary">Unused</span>' ?></td>
                <td><?= e($c['used_by_name'] ?? '-') ?></td>
                <td><?= e($c['expires_at'] ? format_dt($c['expires_at']) : '-') ?></td>
                <td class="no-print">
                  <form method="post" class="d-inline" onsubmit="return confirm('Delete this code?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger">Delete</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php render_layout_end(); ?>
