<?php
require_once __DIR__ . '/_common.php';
request_require_interface('recipient');
$id = filter_var($_GET['id'] ?? $_POST['id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
$request = request_fetch($id);
if (!$request || (int) $request['recipient_id'] !== request_id() || $request['status'] !== 'pending') {
    http_response_code(403);
    request_render_start('Edit request');
    echo '<div class="alert alert-danger">Only your own pending requests can be edited.</div>';
    request_render_end();
    exit;
}

$errors = [];
$listingId = filter_var($_POST['listing_id'] ?? $request['listing_id'], FILTER_VALIDATE_INT);
$quantityValue = (string) ($_POST['quantity_requested'] ?? $request['quantity_requested']);
$note = trim((string) ($_POST['note'] ?? $request['note'] ?? ''));
$listing = null;
if ($listingId !== false && $listingId !== null && $listingId > 0) {
    $stmt = mysqli_prepare($conn, 'SELECT listing_id, donor_id, title, quantity, expiry_date, district, address, status FROM food_listings WHERE listing_id = ?');
    mysqli_stmt_bind_param($stmt, 'i', $listingId);
    mysqli_stmt_execute($stmt);
    $listing = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: null;
    mysqli_stmt_close($stmt);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    request_check_csrf();
    if (!$listing) {
        $errors[] = 'The selected food listing was not found.';
    } else {
        $invalid = request_listing_is_currently_valid($listing);
        if ($invalid) $errors[] = $invalid;
    }
    $quantity = request_valid_quantity($quantityValue);
    if ($quantity === null) $errors[] = 'Enter a whole number quantity greater than zero.';
    elseif ($listing && $quantity > (int) $listing['quantity']) $errors[] = 'Requested quantity cannot exceed the available quantity.';
    if (strlen($note) > 5000) $errors[] = 'Note must be 5000 characters or fewer.';

    if (!$errors) {
        $stmt = mysqli_prepare($conn, "UPDATE requests SET listing_id = ?, quantity_requested = ?, note = ? WHERE request_id = ? AND recipient_id = ? AND status = 'pending'");
        $uid = request_id();
        mysqli_stmt_bind_param($stmt, 'iisii', $listingId, $quantity, $note, $id, $uid);
        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            request_flash('success', 'Your pending request was updated.');
            header('Location: index.php');
            exit;
        }
        mysqli_stmt_close($stmt);
        $errors[] = 'The request could not be updated. Please try again.';
    }
}

$stmt = mysqli_prepare($conn, "SELECT listing_id, title, quantity, expiry_date, district, address, status FROM food_listings WHERE status = 'available' AND expiry_date >= CURDATE() AND donor_id <> ? ORDER BY created_at DESC");
$currentUserId = request_id();
mysqli_stmt_bind_param($stmt, 'i', $currentUserId);
mysqli_stmt_execute($stmt);
$listings = mysqli_stmt_get_result($stmt);
$availableIds = [];
if ($listings instanceof mysqli_result) {
    while ($item = mysqli_fetch_assoc($listings)) {
        $availableIds[] = (int) $item['listing_id'];
    }
    if (mysqli_num_rows($listings) > 0) {
        mysqli_data_seek($listings, 0);
    }
}

request_render_start('Edit request');
?>
<h1 class="h3 mb-3">Edit pickup request</h1>
<?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= request_h($error) ?></div><?php endforeach; ?>
<form method="post" class="card card-body shadow-sm request-form" data-request-form>
    <?= request_csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $id ?>">
    <div class="mb-3">
        <label for="listing_id" class="form-label">Available food</label>
        <select required class="form-select" id="listing_id" name="listing_id" data-listing-select>
            <option value="">Choose a listing</option>
            <?php if (!in_array((int) $request['listing_id'], $availableIds, true)): ?>
                <option value="<?= (int) $request['listing_id'] ?>" data-title="<?= request_h($request['title']) ?>" data-quantity="<?= (int) $request['listing_quantity'] ?>" data-address="<?= request_h($request['address']) ?>" data-district="<?= request_h($request['district']) ?>" data-expiry="<?= request_h($request['expiry_date']) ?>" <?= (int) $listingId === (int) $request['listing_id'] ? 'selected' : '' ?>><?= request_h($request['title'] . ' — ' . $request['district'] . ' (current listing; ' . $request['listing_status'] . ')') ?></option>
            <?php endif; ?>
            <?php if ($listings instanceof mysqli_result): while ($item = mysqli_fetch_assoc($listings)): ?>
                <option value="<?= (int) $item['listing_id'] ?>" data-title="<?= request_h($item['title']) ?>" data-quantity="<?= (int) $item['quantity'] ?>" data-address="<?= request_h($item['address']) ?>" data-district="<?= request_h($item['district']) ?>" data-expiry="<?= request_h($item['expiry_date']) ?>" <?= (int) $listingId === (int) $item['listing_id'] ? 'selected' : '' ?>><?= request_h($item['title'] . ' — ' . $item['district'] . ' (' . $item['quantity'] . ' available)') ?></option>
            <?php endwhile; endif; ?>
            <?php if ($listingId && !$listing): ?><option value="<?= (int) $listingId ?>" selected>Selected listing unavailable</option><?php endif; ?>
        </select>
    </div>
    <div class="alert alert-light border" data-listing-details aria-live="polite">
        <strong data-listing-title><?= request_h($listing['title'] ?? '') ?></strong><br>
        <span data-listing-quantity><?= $listing ? 'Listing quantity: ' . request_h($listing['quantity']) : '' ?></span><br>
        <span data-listing-location><?= $listing ? 'Pickup location: ' . request_h($listing['address'] . ', ' . $listing['district']) : '' ?></span><br>
        <span data-listing-expiry><?= $listing ? 'Expires: ' . request_h($listing['expiry_date']) : '' ?></span>
    </div>
    <div class="mb-3"><label class="form-label" for="quantity_requested">Quantity</label><input required type="number" min="1" max="<?= $listing ? (int) $listing['quantity'] : '' ?>" class="form-control" id="quantity_requested" name="quantity_requested" value="<?= request_h($quantityValue) ?>"></div>
    <div class="mb-3"><label class="form-label" for="note">Note <span class="text-muted">(optional)</span></label><textarea maxlength="5000" class="form-control" id="note" name="note" rows="4"><?= request_h($note) ?></textarea></div>
    <div class="d-flex flex-wrap gap-2"><button type="submit" class="btn btn-success">Save changes</button><a class="btn btn-outline-secondary" href="view.php?id=<?= (int) $id ?>">Back to request</a></div>
</form>
<?php mysqli_stmt_close($stmt); request_render_end(); ?>


