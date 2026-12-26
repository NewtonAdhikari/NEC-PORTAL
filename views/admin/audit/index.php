<div class="toolbar">
    <form method="get" action="<?= e(url('/admin/audit')) ?>">
        <input class="form-control" name="action" placeholder="Filter by action prefix e.g. blueprint." value="<?= e($action) ?>">
        <button class="btn btn-primary btn-sm" type="submit">Filter</button>
    </form>
</div>

<div class="table-wrap">
    <table class="data-table" id="auditTable" data-enhance>
        <thead><tr><th data-sort="0">ID</th><th data-sort="1">Time</th><th>User</th><th>Action</th><th>Entity</th><th>Details</th><th>IP</th></tr></thead>
        <tbody>
        <?php if (!$logs): ?><tr><td colspan="7" class="table-empty">No audit entries.</td></tr><?php endif; ?>
        <?php foreach ($logs as $l): ?>
        <tr>
            <td><?= (int) $l['id'] ?></td>
            <td><?= e($l['created_at']) ?></td>
            <td><?= e($l['username'] ?: ($l['user_id'] ? '#' . $l['user_id'] : '-')) ?></td>
            <td><span class="chip"><?= e($l['action']) ?></span></td>
            <td class="text-secondary"><?= e($l['entity_type'] ?: '-') ?><?= $l['entity_id'] ? ' #' . (int) $l['entity_id'] : '' ?></td>
            <td style="max-width:260px;"><?= e(mb_substr($l['details'] ?? '', 0, 120)) ?></td>
            <td><?= e($l['ip_address'] ?? '') ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?= paginate_links($total, $page, $perPage, 'action=' . urlencode($action)) ?>
