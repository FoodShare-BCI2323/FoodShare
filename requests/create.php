<?php
require_once __DIR__ . '/_common.php';
request_require_interface('recipient');
$errors = [];
$listingId = filter_var($_GET['listing_id'] ?? $_POST['listing_id'] ?? null, FILTER_VALIDATE_INT);
$quantityValue = (string) ($_POST['quantity_requested'] ?? '1');
$note = trim((string) ($_POST['note'] ?? ''));
$listing = null;
if ($listingId) {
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
    elseif ($listing && $quantity > (int) $listing['quantity']) $errors[] = 'Requested quantity cannot exceed the listed quantity.';
    if (strlen($note) > 5000) $errors[] = 'Note must be 5000 characters or fewer.';
    if (!$errors) {
        $stmt = mysqli_prepare($conn, "INSERT INTO requests (listing_id, recipient_id, quantity_requested, note, status) VALUES (?, ?, ?, ?, 'pending')");
        $uid = request_id();
        mysqli_stmt_bind_param($stmt, 'iiis', $listingId, $uid, $quantity, $note);
        if (mysqli_stmt_execute($stmt)) {
            $newId = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);
            request_flash('success', 'Pickup request submitted successfully.');
            header('Location: index.php'); exit;
        }
        $errors[] = 'The request could not be saved. Please try again.';
        mysqli_stmt_close($stmt);
    }
}
$stmt = mysqli_prepare($conn, "SELECT listing_id, title, quantity, expiry_date, district, address FROM food_listings WHERE status = 'available' AND expiry_date >= CURDATE() AND donor_id <> ? ORDER BY created_at DESC");
$currentUserId = request_id();
mysqli_stmt_bind_param($stmt, 'i', $currentUserId);
mysqli_stmt_execute($stmt);
$listings = mysqli_stmt_get_result($stmt);
request_render_start('Create pickup request');
?>
<h1 class="h3 mb-3">Request food</h1>
<?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= request_h($error) ?></div><?php endforeach; ?>
<form method="post" class="card card-body shadow-sm request-form" data-request-form>
    <?= request_csrf_field() ?>
    <div class="mb-3"><label for="listing_id" class="form-label">Available food</label><select required class="form-select" id="listing_id" name="listing_id"><option value="">Choose a listing</option><?php while ($item = mysqli_fetch_assoc($listings)): ?><option value="<?= (int) $item['listing_id'] ?>" <?= (int) $listingId === (int) $item['listing_id'] ? 'selected' : '' ?>><?= request_h($item['title'] . ' — ' . $item['district'] . ' (' . $item['quantity'] . ' available)') ?></option><?php endwhile; ?></select></div>
    <?php if ($listing): ?><div class="alert alert-light border"><strong><?= request_h($listing['title']) ?></strong><br><?= request_h($listing['address'] . ', ' . $listing['district']) ?> · Expires <?= request_h($listing['expiry_date']) ?></div><?php endif; ?>
    <div class="mb-3"><label for="quantity_requested" class="form-label">Quantity</label><input required type="number" min="1" max="<?= $listing ? (int) $listing['quantity'] : '' ?>" class="form-control" id="quantity_requested" name="quantity_requested" value="<?= request_h($quantityValue) ?>"></div>
    <div class="mb-3"><label for="note" class="form-label">Note <span class="text-muted">(optional)</span></label><textarea maxlength="5000" class="form-control" id="note" name="note" rows="4"><?= request_h($note) ?></textarea></div>
    <div class="d-flex gap-2"><button class="btn btn-success">Submit</button><a class="btn btn-outline-secondary" href="index.php">Back</a></div>
</form>
<?php mysqli_stmt_close($stmt); request_render_end(); ?>

