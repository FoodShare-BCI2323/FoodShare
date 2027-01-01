<?php
require_once __DIR__ . '/_common.php';

$interface = request_interface();
$isAdmin = $interface === 'admin';
$incoming = $interface === 'donor' || ($isAdmin && isset($_GET['incoming']) && $_GET['incoming'] === '1');
$search = trim((string) ($_GET['q'] ?? ''));
$status = (string) ($_GET['status'] ?? '');
$allowedStatuses = ['pending', 'approved', 'rejected', 'collected'];
if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}
$where = [];
$types = '';
$params = [];
if ($isAdmin && $incoming) {
    // Preserve the existing admin incoming-request scope.
} elseif ($interface === 'donor') {
    $where[] = 'l.donor_id = ?';
    $types .= 'i';
    $params[] = request_id();
} else {
    $where[] = 'r.recipient_id = ?';
    $types .= 'i';
    $params[] = request_id();
}
if ($status !== '') {
    $where[] = 'r.status = ?';
    $types .= 's';
    $params[] = $status;
}
if ($search !== '') {
    $where[] = 'l.title LIKE ?';
    $types .= 's';
    $params[] = '%' . $search . '%';
}
$sql = 'SELECT r.request_id, r.quantity_requested, r.status, r.created_at,
               l.title, l.district, u.username AS recipient_name
        FROM requests r JOIN food_listings l ON l.listing_id = r.listing_id
        JOIN users u ON u.user_id = r.recipient_id';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY r.created_at DESC, r.request_id DESC';
$stmt = mysqli_prepare($conn, $sql);
if ($types !== '') {
    $bindValues = [$types];
    foreach ($params as $key => $value) {
        $params[$key] = $value;
        $bindValues[] = &$params[$key];
    }
    call_user_func_array([$stmt, 'bind_param'], $bindValues);
}
mysqli_stmt_execute($stmt);
$rows = mysqli_stmt_get_result($stmt);

$counts = ['pending' => 0, 'approved' => 0, 'rejected' => 0, 'collected' => 0];
if ($interface === 'donor') {
    $countStmt = mysqli_prepare($conn, 'SELECT r.status, COUNT(*) AS total FROM requests r JOIN food_listings l ON l.listing_id = r.listing_id WHERE l.donor_id = ? GROUP BY r.status');
    $uid = request_id();
    mysqli_stmt_bind_param($countStmt, 'i', $uid);
    mysqli_stmt_execute($countStmt);
    $countRows = mysqli_stmt_get_result($countStmt);
    while ($countRow = mysqli_fetch_assoc($countRows)) {
        if (array_key_exists($countRow['status'], $counts)) {
            $counts[$countRow['status']] = (int) $countRow['total'];
        }
    }
    mysqli_stmt_close($countStmt);
}

$title = $interface === 'donor' ? 'Incoming pickup requests' : ($isAdmin && $incoming ? 'Incoming requests' : 'My pickup requests');
request_render_start($title);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0"><?= request_h($title) ?></h1>
    <div class="d-flex gap-2">
        <?php if ($interface === 'recipient' || $isAdmin): ?><a class="btn btn-success" href="create.php">Request food</a><?php endif; ?>
        <?php if ($interface === 'donor'): ?><a class="btn btn-success" href="../listings/create.php">+ Add Food</a><?php endif; ?>
        <?php if ($isAdmin): ?><a class="btn btn-outline-success" href="index.php<?= $incoming ? '' : '?incoming=1' ?>"><?= $incoming ? 'My requests' : 'Incoming requests' ?></a><?php endif; ?>
    </div>
</div>
<?php if ($interface === 'donor'): ?>
    <div class="row row-cols-2 row-cols-lg-4 g-3 mb-4">
        <?php foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'collected' => 'Collected'] as $key => $label): ?>
            <div class="col"><div class="card h-100 border-success shadow-sm"><div class="card-body"><div class="text-muted small"><?= request_h($label) ?></div><div class="display-6 text-success"><?= (int) $counts[$key] ?></div></div></div></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<form class="row g-2 mb-3" method="get">
    <?php if ($isAdmin && $incoming): ?><input type="hidden" name="incoming" value="1"><?php endif; ?>
    <div class="col-sm-7"><label class="visually-hidden" for="q">Food title</label><input class="form-control" id="q" name="q" value="<?= request_h($search) ?>" placeholder="Search food title"></div>
    <div class="col-sm-3"><label class="visually-hidden" for="status">Status</label><select class="form-select" id="status" name="status"><option value="">All statuses</option><?php foreach ($allowedStatuses as $item): ?><option value="<?= request_h($item) ?>" <?= $status === $item ? 'selected' : '' ?>><?= ucfirst($item) ?></option><?php endforeach; ?></select></div>
    <div class="col-sm-2 d-grid"><button class="btn btn-outline-secondary">Search / filter</button></div>
</form>
<?php if (mysqli_num_rows($rows) === 0): ?>
    <div class="alert alert-info">No pickup requests match these filters.</div>
<?php else: ?>
    <div class="table-responsive bg-white rounded shadow-sm"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>Food</th><?php if ($incoming): ?><th>Recipient</th><?php endif; ?><th>Quantity</th><th>Status</th><th>District</th><th>Created</th><th></th></tr></thead>
        <tbody><?php while ($row = mysqli_fetch_assoc($rows)): ?><tr>
            <td><?= request_h($row['title']) ?></td><?php if ($incoming): ?><td><?= request_h($row['recipient_name']) ?></td><?php endif; ?>
            <td><?= request_h($row['quantity_requested']) ?></td><td><span class="badge text-bg-secondary"><?= request_h(ucfirst($row['status'])) ?></span></td>
            <td><?= request_h($row['district']) ?></td><td><?= request_h($row['created_at']) ?></td>
            <td><a class="btn btn-sm btn-outline-success" href="view.php?id=<?= (int) $row['request_id'] ?>&amp;from=<?= $incoming ? 'incoming' : 'mine' ?>">Details</a></td>
        </tr><?php endwhile; ?></tbody>
    </table></div>
<?php endif; ?>
<?php mysqli_stmt_close($stmt); request_render_end(); ?>

