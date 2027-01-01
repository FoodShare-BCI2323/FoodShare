<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_login();

if (!isset($_SESSION['request_csrf_token'])) {
    $_SESSION['request_csrf_token'] = bin2hex(random_bytes(32));
}

function request_h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function request_is_admin(): bool
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function request_id(): int
{
    return (int) $_SESSION['user_id'];
}

function request_interface(): string
{
    static $interface = null;
    if ($interface !== null) {
        return $interface;
    }
    if (request_is_admin()) {
        return $interface = 'admin';
    }

    global $conn;
    $stmt = mysqli_prepare($conn, 'SELECT default_request_view FROM users WHERE user_id = ?');
    $uid = request_id();
    mysqli_stmt_bind_param($stmt, 'i', $uid);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    $choice = $row['default_request_view'] ?? 'recipient';
    return $interface = in_array($choice, ['recipient', 'donor'], true) ? $choice : 'recipient';
}

function request_require_interface(string $required): void
{
    if (request_is_admin() || request_interface() === $required) {
        return;
    }
    http_response_code(403);
    exit('This page is not available in your selected pickup request interface.');
}

function request_return_context($requested = null): string
{
    $interface = request_interface();
    if ($interface === 'donor') {
        return 'incoming';
    }
    if ($interface === 'recipient') {
        return 'mine';
    }
    return is_string($requested) && in_array($requested, ['mine', 'incoming'], true) ? $requested : 'mine';
}

function request_csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . request_h($_SESSION['request_csrf_token']) . '">';
}

function request_check_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['request_csrf_token'], $token)) {
        http_response_code(403);
        exit('Invalid or expired form token. Return to the previous page and try again.');
    }
}

function request_flash(string $type, string $message): void
{
    $_SESSION['request_flash'] = ['type' => $type, 'message' => $message];
}

function request_render_start(string $title): void
{
    $flash = $_SESSION['request_flash'] ?? null;
    unset($_SESSION['request_flash']);
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= request_h($title) ?> | FoodShare</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="requests.css" rel="stylesheet">
    </head>
    <body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-success">
        <div class="container">
            <a class="navbar-brand" href="index.php">FoodShare Requests</a>
            <div class="d-flex align-items-center gap-3 text-white">
                <span><?= request_h($_SESSION['username'] ?? 'User') ?></span>
                <a class="btn btn-outline-light btn-sm" href="../auth/logout.php">Log out</a>
            </div>
        </div>
    </nav>
    <main class="container py-4">
        <?php if ($flash): ?>
            <div class="alert alert-<?= request_h($flash['type']) ?> alert-dismissible fade show" role="alert">
                <?= request_h($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
    <?php
}

function request_render_end(): void
{
    ?>
    </main>
    <footer class="container pb-4 text-muted small">FoodShare pickup requests</footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="requests.js"></script>
    </body>
    </html>
    <?php
}

function request_fetch(int $id): ?array
{
    global $conn;
    $sql = 'SELECT r.request_id, r.listing_id, r.recipient_id, r.quantity_requested,
                   r.note, r.status, r.created_at, l.title, l.quantity AS listing_quantity,
                   l.expiry_date, l.district, l.address, l.latitude, l.longitude, l.donor_id, l.status AS listing_status
            FROM requests r JOIN food_listings l ON l.listing_id = r.listing_id
            WHERE r.request_id = ?';
    $interface = request_interface();
    if ($interface === 'admin') {
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'i', $id);
    } elseif ($interface === 'donor') {
        $sql .= ' AND l.donor_id = ?';
        $stmt = mysqli_prepare($conn, $sql);
        $uid = request_id();
        mysqli_stmt_bind_param($stmt, 'ii', $id, $uid);
    } else {
        $sql .= ' AND r.recipient_id = ?';
        $stmt = mysqli_prepare($conn, $sql);
        $uid = request_id();
        mysqli_stmt_bind_param($stmt, 'ii', $id, $uid);
    }
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: null;
    mysqli_stmt_close($stmt);
    return $row;
}

function request_user_can_manage(array $request): bool
{
    return request_is_admin() || (request_interface() === 'donor' && (int) $request['donor_id'] === request_id());
}

function request_valid_quantity($value): ?int
{
    $quantity = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $quantity === false ? null : $quantity;
}

function request_listing_is_currently_valid(array $listing): ?string
{
    if ($listing['status'] !== 'available') {
        return 'This food listing is not available for new requests.';
    }
    if (strtotime((string) $listing['expiry_date']) < strtotime(date('Y-m-d'))) {
        return 'This food listing has expired.';
    }
    if ((int) $listing['donor_id'] === request_id()) {
        return 'You cannot request your own food listing.';
    }
    return null;
}
?>

