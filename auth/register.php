<?php
include "../includes/db.php";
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


          <form method="post" action="register.php" id="registerForm">
            <div class="mb-3">
              <label for="username" class="form-label">Username</label>
              <input type="text" class="form-control" id="username" name="username">
            </div>  

            <div class="mb-3">
              <label for="email" class="form-label">Email</label>
              <input type="email" class="form-control" id="email" name="email">
            </div> 

            <div class="mb-3">
              <label for="district" class="form-label">District</label>
              <select class="form-select" id="disctrict" name="district">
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
          

        </div>
      </div>
    </div>
  </div>
</div>
</body>
</html>