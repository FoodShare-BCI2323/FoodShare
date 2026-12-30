<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
    
<?php if (isset($_SESSION["username"])) { ?>
   Welcome, <?php echo htmlspecialchars($_SESSION["username"]); ?> (<?php echo htmlspecialchars($_SESSION["role"]); ?>)
   <a href="auth/logout.php">Logout</a>
<?php } else { ?>
   <a href="auth/login.php">Login</a> | <a href="auth/register.php">Register</a>
<?php } ?>