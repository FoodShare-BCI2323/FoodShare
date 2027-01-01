<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!defined("BASE_URL")) {
    define("BASE_URL", "/FoodShare");
}
$loggedIn = isset($_SESSION["user_id"]);
$role = $_SESSION["role"] ?? "";
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
  <div class="container">
    <a class="navbar-brand" href="<?php echo BASE_URL; ?>/index.php">FoodShare</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/index.php">Home</a></li>
        <?php if ($loggedIn): ?>
          <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/listings/">Food Listings</a></li>
          <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/requests/">Requests</a></li>
          <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/centres/">Pickup Centres</a></li>
        <?php endif; ?>
        <?php if ($role === "admin"): ?>
          <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/admin/dashboard.php">Admin Dashboard</a></li>
        <?php endif; ?>
      </ul>

      <ul class="navbar-nav">
        <?php if ($loggedIn): ?>
          <li class="nav-item"><span class="navbar-text me-3"><?php echo htmlspecialchars($_SESSION["username"]); ?> (<?php echo htmlspecialchars($role); ?>)</span></li>
          <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/auth/logout.php">Logout</a></li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/auth/login.php">Login</a></li>
          <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/auth/register.php">Register</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>