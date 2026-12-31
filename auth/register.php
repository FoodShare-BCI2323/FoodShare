<?php
include "../includes/db.php";

$errors = [];
$username = $email = $district = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"]);
    $email = trim($_POST["email"]);
    $district = $_POST["district"];
    $password = $_POST["password"];
    $confirm = $_POST["confirmpassword"];

    if ($username === "" || $email === "" || $district === "" || $password === "" || $confirm === "") {
        $errors[] = "All fields are required.";
    }
    if (strlen($username) < 5) {
        $errors[] = "Username must be at least 5 characters.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }
    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters.";
    }
    if ($password !== $confirm) {
        $errors[] = "Passwords do not match.";
    }

    // duplicate check
    if (empty($errors)) {
        $stmt = mysqli_prepare($conn, "SELECT user_id FROM users WHERE username = ? OR email = ?");
        mysqli_stmt_bind_param($stmt, "ss", $username, $email);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        if (mysqli_stmt_num_rows($stmt) > 0) {
            $errors[] = "Username or email is already registered.";
        }
        mysqli_stmt_close($stmt);
    }

    // save the user
    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($conn, "INSERT INTO users (username, email, password, district) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssss", $username, $email, $hash, $district);
        if (mysqli_stmt_execute($stmt)) {
            header("Location: login.php?registered=1");
            exit();
        } else {
            $errors[] = "Registration failed. Please try again.";
        }
        mysqli_stmt_close($stmt);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | FoodShare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">


</head>


<body class="bg-light">
<div class="container">
  <div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
      <div class="card shadow-sm mt-5">
        <div class="card-body p-4">
          <h3 class="text-center mb-3">Create your account</h3>

          <!--error message-->
          <?php foreach ($errors as $e) { echo '<div class="alert alert-danger">' . htmlspecialchars($e) . '</div>'; } ?>
          
          <!--JS empty error box-->
          <div id="jsErrors" class="alert alert-danger d-none"></div>


          <!--<form method="post" action="register.php" id="registerForm">-->
            <form id="registerForm" method="post" action="register.php">
            <div class="mb-3">
              <label for="username" class="form-label">Username</label>
              <input type="text" class="form-control" id="username" name="username"
                    value="<?php echo htmlspecialchars($username); ?>"> <!--add value to username input-->
            </div>  

            <div class="mb-3">
              <label for="email" class="form-label">Email</label>
              <input type="email" class="form-control" id="email" name="email"
                    value="<?php echo htmlspecialchars($email); ?>">  <!--add value to email input-->
            </div> 

            <div class="mb-3">
              <label for="district" class="form-label">District</label>
              <select class="form-select" id="district" name="district">
                <option value="">Choose your district</option>
                <option value="Pekan">Pekan</option>
                <option value="Kuantan">Kuantan</option>
                <option value="Gambang">Gambang</option>
              </select>
            </div> 

            <div class="mb-3">
              <label for="password" class="form-label">Password</label>
              <input type="password" class="form-control" id="password" name="password">
            </div> 

            <div class="mb-3">
              <label for="confirmpassword" class="form-label">Confirm Password</label>
              <input type="password" class="form-control" id="confirmpassword" name="confirmpassword">
            </div> 


            <button type="submit" class="btn btn-success w-100">Register</button>
          </form>
          
          <a href="login.php">Already have an account? Login</a>

        </div>
      </div>
    </div>
  </div>
</div>

<!--JS LINK-->
    <script src="../js/register.js"></script>

    
</body>
</html>