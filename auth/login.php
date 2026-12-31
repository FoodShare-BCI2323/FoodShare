<?php
session_start();
include "../includes/db.php";

$errors = [];
$login = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $login = trim($_POST["login"]);
    $password = $_POST["password"];

    if ($login === "" || $password === "") {
        $errors[] = "Please enter your username or email and your password.";
    } else {
        $stmt = mysqli_prepare($conn, "SELECT user_id, username, password, role FROM users WHERE username = ? OR email = ?");
        mysqli_stmt_bind_param($stmt, "ss", $login, $login);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if ($user && password_verify($password, $user["password"])) {
            session_regenerate_id(true);
            $_SESSION["user_id"] = $user["user_id"];
            $_SESSION["username"] = $user["username"];
            $_SESSION["role"] = $user["role"];
            header("Location: ../index.php");
            exit();
        } else {
            $errors[] = "Invalid username/email or password.";
        }
    }
}
?>

<!--HTML-->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | FoodShare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container">
  <div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
      <div class="card shadow-sm mt-5">
        <div class="card-body p-4">
          <h3 class="text-center mb-3">Login</h3>

          <!--error message-->
          <?php foreach ($errors as $e) { echo '<div class="alert alert-danger">' . htmlspecialchars($e) . '</div>'; } ?>
          
          <!--JS error-->
          <div id="jsErrors" class="alert alert-danger d-none"></div>

          <!--<form method="post" action="login.php" id="loginForm">-->
          <form id="loginForm" method="post" action="login.php">
            <div class="mb-3">
              <label for="login" class="form-label">Username or Email</label>
              <input type="text" class="form-control" id="login" name="login"
                    value="<?php echo htmlspecialchars($login); ?>"> <!--add value to username or email input for login-->
            </div>  


            <div class="mb-3">
              <label for="password" class="form-label">Password</label>
              <input type="password" class="form-control" id="password" name="password">
            </div> 



            <button type="submit" class="btn btn-success w-100">Login</button>
          </form>

          <a href="register.php">Create an account</a>
          

        </div>
      </div>
    </div>
  </div>
</div>

      <script src="../js/login.js"></script>
      
</body>
</html>