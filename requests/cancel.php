<?php
require_once __DIR__ . '/_common.php';
request_require_interface('recipient');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method not allowed.'); }
request_check_csrf();
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
$stmt = mysqli_prepare($conn, "DELETE FROM requests WHERE request_id = ? AND recipient_id = ? AND status = 'pending'");
$uid = request_id(); mysqli_stmt_bind_param($stmt, 'ii', $id, $uid); mysqli_stmt_execute($stmt); $deleted = mysqli_stmt_affected_rows($stmt); mysqli_stmt_close($stmt);
request_flash($deleted === 1 ? 'success' : 'warning', $deleted === 1 ? 'The pending request was cancelled.' : 'The request was not found or is no longer pending.');
header('Location: index.php'); exit;
