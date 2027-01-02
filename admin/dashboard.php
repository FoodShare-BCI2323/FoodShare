<?php
include_once "../includes/auth.php";
require_admin();
include "../includes/db.php";

function count_rows($conn, $sql) {
    try {
        $result = mysqli_query($conn, $sql);
        $row = mysqli_fetch_row($result);
        return (int) $row[0];
    } catch (Throwable $e) {
        return null;
    }
}

$cards = [
    ["Total users",       count_rows($conn, "SELECT COUNT(*) FROM users")],
    ["Admins",            count_rows($conn, "SELECT COUNT(*) FROM users WHERE role = 'admin'")],
    ["Food listings",     count_rows($conn, "SELECT COUNT(*) FROM food_listings")],
    ["Pickup requests",   count_rows($conn, "SELECT COUNT(*) FROM requests")],
    ["Pending requests",  count_rows($conn, "SELECT COUNT(*) FROM requests WHERE status = 'pending'")],
    ["Collected",         count_rows($conn, "SELECT COUNT(*) FROM requests WHERE status = 'collected'")],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | FoodShare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include "../includes/navbar.php"; ?>

<div class="container mt-4">
  <h2 class="mb-4">Admin Dashboard</h2>

  <a href="users.php" class="btn btn-success mb-4">Manage users</a>

  <div class="row g-3 mb-4">
    <?php foreach ($cards as $card): ?>
      <div class="col-6 col-md-4">
        <div class="card shadow-sm h-100">
          <div class="card-body">
            <div class="text-muted"><?php echo htmlspecialchars($card[0]); ?></div>
            <div class="display-6"><?php echo $card[1] === null ? "N/A" : $card[1]; ?></div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="card shadow-sm mb-4">
    <div class="card-body">
        <h5 class="card-title">Weather in Pekan</h5>
        <div id="weatherBox" class="text-muted">Loading weather...</div>
  </div>

</div>



<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script src="../js/admin.js"></script>

</body>
</html>