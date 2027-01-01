<?php
require_once __DIR__ . '/_common.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method not allowed.'); }
request_check_csrf();
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
$navigation = request_return_context($_POST['from'] ?? null);
$action = (string) ($_POST['action'] ?? '');
$request = request_fetch($id);
if (!$request || !request_user_can_manage($request)) { http_response_code(403); exit('You are not authorized to manage this request.'); }
$success = false;
$message = 'That status transition is not allowed.';
if ($action === 'approve' && $request['status'] === 'pending') {
    mysqli_begin_transaction($conn);
    try {
        $listingStmt = mysqli_prepare($conn, 'SELECT quantity, expiry_date FROM food_listings WHERE listing_id = ? FOR UPDATE');
        mysqli_stmt_bind_param($listingStmt, 'i', $request['listing_id']); mysqli_stmt_execute($listingStmt);
        $listing = mysqli_fetch_assoc(mysqli_stmt_get_result($listingStmt)); mysqli_stmt_close($listingStmt);
        if (!$listing || strtotime((string) $listing['expiry_date']) < strtotime(date('Y-m-d'))) {
            throw new RuntimeException('The listing is missing or expired.');
        }
        $sumStmt = mysqli_prepare($conn, "SELECT COALESCE(SUM(quantity_requested), 0) AS allocated FROM requests WHERE listing_id = ? AND status IN ('approved', 'collected')");
        mysqli_stmt_bind_param($sumStmt, 'i', $request['listing_id']); mysqli_stmt_execute($sumStmt);
        $allocated = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($sumStmt))['allocated']; mysqli_stmt_close($sumStmt);
        if ($allocated + (int) $request['quantity_requested'] > (int) $listing['quantity']) {
            throw new RuntimeException('There is not enough unallocated food quantity to approve this request.');
        }
        $update = mysqli_prepare($conn, "UPDATE requests SET status = 'approved' WHERE request_id = ? AND status = 'pending'");
        mysqli_stmt_bind_param($update, 'i', $id); mysqli_stmt_execute($update); $changed = mysqli_stmt_affected_rows($update); mysqli_stmt_close($update);
        if ($changed !== 1) throw new RuntimeException('The request status changed before approval.');
        mysqli_commit($conn); $success = true; $message = 'Request approved.';
    } catch (Throwable $error) {
        mysqli_rollback($conn); $message = $error instanceof RuntimeException ? $error->getMessage() : 'Approval failed. Please try again.';
    }
} elseif ($action === 'reject' && $request['status'] === 'pending') {
    $stmt = mysqli_prepare($conn, "UPDATE requests SET status = 'rejected' WHERE request_id = ? AND status = 'pending'");
    mysqli_stmt_bind_param($stmt, 'i', $id); mysqli_stmt_execute($stmt); $success = mysqli_stmt_affected_rows($stmt) === 1; mysqli_stmt_close($stmt); $message = $success ? 'Request rejected.' : $message;
} elseif ($action === 'collect' && $request['status'] === 'approved') {
    $stmt = mysqli_prepare($conn, "UPDATE requests SET status = 'collected' WHERE request_id = ? AND status = 'approved'");
    mysqli_stmt_bind_param($stmt, 'i', $id); mysqli_stmt_execute($stmt); $success = mysqli_stmt_affected_rows($stmt) === 1; mysqli_stmt_close($stmt); $message = $success ? 'Request marked as collected.' : $message;
}
request_flash($success ? 'success' : 'danger', $message);
if ($success && request_interface() === 'donor') {
    if ($action === 'approve') {
        header('Location: view.php?id=' . $id . '&from=incoming');
        exit;
    }
    if (in_array($action, ['reject', 'collect'], true)) {
        header('Location: index.php?incoming=1');
        exit;
    }
}
header('Location: view.php?id=' . $id . '&from=' . $navigation);
exit;


