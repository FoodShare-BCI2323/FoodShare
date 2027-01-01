<?php
require_once __DIR__ . '/_common.php';
require_once __DIR__ . '/_geocoding.php';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$navigation = request_return_context($_GET['from'] ?? null);
$backUrl = $navigation === 'incoming' ? 'index.php?incoming=1' : 'index.php';
$request = request_fetch($id);
if (!$request) { http_response_code(404); request_render_start('Request not found'); echo '<div class="alert alert-warning">Request not found or you do not have access.</div>'; request_render_end(); exit; }
$isRecipient = (int) $request['recipient_id'] === request_id();
$canManage = request_user_can_manage($request);
$canViewPickupMap = $isRecipient && request_interface() === 'recipient' && $navigation === 'mine';
$pickupCoordinates = null;
if ($canViewPickupMap) {
    if (is_numeric($request['latitude'] ?? null) && is_numeric($request['longitude'] ?? null)) {
        $savedLatitude = (float) $request['latitude'];
        $savedLongitude = (float) $request['longitude'];
        if (is_finite($savedLatitude) && is_finite($savedLongitude)
            && $savedLatitude >= -90 && $savedLatitude <= 90 && $savedLongitude >= -180 && $savedLongitude <= 180) {
            $pickupCoordinates = ['lat' => $savedLatitude, 'lon' => $savedLongitude, 'precision' => 'exact'];
        }
    }
    if (!$pickupCoordinates) {
        $pickupCoordinates = request_geocode_pickup_location((string) $request['address'], (string) $request['district']);
    }
}
request_render_start('Request details');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><h1 class="h3 mb-0">Pickup request #<?= (int) $request['request_id'] ?></h1><a class="btn btn-outline-secondary" href="<?= request_h($backUrl) ?>">Back to requests</a></div>
<section class="card card-body shadow-sm"><h2 class="h5"><?= request_h($request['title']) ?></h2>
    <dl class="row mb-0"><dt class="col-sm-3">Status</dt><dd class="col-sm-9"><?= request_h(ucfirst($request['status'])) ?></dd><dt class="col-sm-3">Requested quantity</dt><dd class="col-sm-9"><?= request_h($request['quantity_requested']) ?></dd><dt class="col-sm-3">Listing quantity</dt><dd class="col-sm-9"><?= request_h($request['listing_quantity']) ?></dd><dt class="col-sm-3">Pickup location</dt><dd class="col-sm-9"><?= request_h($request['address'] . ', ' . $request['district']) ?></dd><dt class="col-sm-3">Food expires</dt><dd class="col-sm-9"><?= request_h($request['expiry_date']) ?></dd><dt class="col-sm-3">Created</dt><dd class="col-sm-9"><?= request_h($request['created_at']) ?></dd><dt class="col-sm-3">Note</dt><dd class="col-sm-9"><?= nl2br(request_h($request['note'] ?? '—')) ?></dd></dl>
</section>
<?php if ($canViewPickupMap): ?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<section class="card shadow-sm mt-3" aria-labelledby="pickup-map-heading">
    <div class="card-body">
        <h2 class="h5 card-title" id="pickup-map-heading">Pickup Location Map</h2>
        <p class="mb-2"><strong><?= $pickupCoordinates && $pickupCoordinates['precision'] === 'approximate' ? 'Approximate pickup area' : ($pickupCoordinates ? 'Verified pickup location' : 'Exact pickup location is currently unavailable.') ?></strong></p>
        <?php if ($pickupCoordinates && $pickupCoordinates['precision'] === 'approximate'): ?><p>Exact cafeteria location is unavailable. Please refer to the original pickup address.</p><?php endif; ?>
        <p class="text-muted">Pickup address: <?= request_h($request['address'] . ', ' . $request['district']) ?></p>
        <?php if ($pickupCoordinates): ?>
            <div id="pickup-location-map" class="pickup-map mb-3" role="region" aria-label="Interactive pickup location map"></div>
            <a class="btn btn-success" target="_blank" rel="noopener noreferrer" href="https://www.openstreetmap.org/?mlat=<?= rawurlencode((string) $pickupCoordinates['lat']) ?>&amp;mlon=<?= rawurlencode((string) $pickupCoordinates['lon']) ?>#map=17/<?= rawurlencode((string) $pickupCoordinates['lat']) ?>/<?= rawurlencode((string) $pickupCoordinates['lon']) ?>">Get Directions<?= $pickupCoordinates['precision'] === 'approximate' ? ' (approximate campus)' : '' ?></a>
            <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin="" onerror="document.getElementById('pickup-map-error').hidden=false"></script>
            <p id="pickup-map-error" class="alert alert-warning mt-3" hidden>The interactive map is currently unavailable. The pickup address is shown above.</p>
            <script>
                (() => {
                    const place = <?= json_encode([
                        'lat' => $pickupCoordinates['lat'],
                        'lon' => $pickupCoordinates['lon'],
                        'precision' => $pickupCoordinates['precision'],
                        'title' => $request['title'],
                        'address' => $request['address'],
                        'district' => $request['district'],
                    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
                    if (typeof L === 'undefined') return;
                    const map = L.map('pickup-location-map').setView([place.lat, place.lon], place.precision === 'exact' ? 17 : 14);
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 19,
                        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>'
                    }).addTo(map);
                    const marker = L.marker([place.lat, place.lon]).addTo(map);
                    const popup = document.createElement('div');
                    const food = document.createElement('strong');
                    food.textContent = place.title;
                    popup.appendChild(food);
                    popup.appendChild(document.createElement('br'));
                    popup.appendChild(document.createTextNode(place.address + ', ' + place.district));
                    marker.bindPopup(popup).openPopup();
                    window.addEventListener('resize', () => map.invalidateSize());
                })();
            </script>
        <?php else: ?>
            <p class="mb-0">The pickup address is preserved above; no verified map coordinates are available.</p>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>
<div class="d-flex flex-wrap align-items-stretch gap-2 mt-3">
    <?php if ($isRecipient && $request['status'] === 'pending' && (request_interface() === 'recipient' || request_is_admin())): ?><a class="btn btn-outline-primary" href="edit.php?id=<?= (int) $request['request_id'] ?>">Edit</a><form class="d-flex" method="post" action="cancel.php" data-confirm="Cancel and delete this pending request?"><?= request_csrf_field() ?><input type="hidden" name="id" value="<?= (int) $request['request_id'] ?>"><button type="submit" class="btn btn-outline-danger">Cancel request</button></form><?php endif; ?>
    <?php if ($canManage && $request['status'] === 'pending'): ?>
        <form method="post" action="action.php"><?= request_csrf_field() ?><input type="hidden" name="id" value="<?= (int) $request['request_id'] ?>"><input type="hidden" name="action" value="approve"><input type="hidden" name="from" value="<?= request_h($navigation) ?>"><button class="btn btn-success">Approve</button></form>
        <form method="post" action="action.php"><?= request_csrf_field() ?><input type="hidden" name="id" value="<?= (int) $request['request_id'] ?>"><input type="hidden" name="action" value="reject"><input type="hidden" name="from" value="<?= request_h($navigation) ?>"><button class="btn btn-outline-danger">Reject</button></form>
    <?php elseif ($canManage && $request['status'] === 'approved'): ?>
        <form method="post" action="action.php" data-confirm="Mark this approved request as collected?"><?= request_csrf_field() ?><input type="hidden" name="id" value="<?= (int) $request['request_id'] ?>"><input type="hidden" name="action" value="collect"><input type="hidden" name="from" value="<?= request_h($navigation) ?>"><button class="btn btn-success">Mark collected</button></form>
    <?php endif; ?>
</div>
<?php request_render_end(); ?>






