<?php
session_start();
$loggedIn = isset($_SESSION["user_id"]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FoodShare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include "includes/navbar.php"; ?>

<div class="container mt-5">
  <div class="p-5 bg-white rounded shadow-sm text-center">
    <h1 class="display-5">FoodShare</h1>
    <p class="lead">Share surplus food with people nearby and help end hunger (SDG 2: Zero Hunger).</p>

    <?php if ($loggedIn): ?>
      <p>Welcome, <strong><?php echo htmlspecialchars($_SESSION["username"]); ?></strong> (<?php echo htmlspecialchars($_SESSION["role"]); ?>)</p>
      <a href="requests/" class="btn btn-success">My requests</a>
    <?php else: ?>
      <a href="auth/register.php" class="btn btn-success me-2">Register</a>
      <a href="auth/login.php" class="btn btn-outline-success">Login</a>
    <?php endif; ?>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>