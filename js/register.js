document.getElementById("registerForm").addEventListener("submit", function (e) {
  const username = document.getElementById("username").value.trim();
  const email = document.getElementById("email").value.trim();
  const district = document.getElementById("district").value.trim();
  const password = document.getElementById("password").value;
  const confirm = document.getElementById("confirmpassword").value;

  const errors = [];

  if (username.length < 5) {
    errors.push("Username must be at least 5 characters.");
  }
  if (!/^\S+@\S+\.\S+$/.test(email)) {
    errors.push("Please enter a valid email address.");
  }
  if (district === "") {
    errors.push("Please choose your district.");
  }
  if (password.length < 8) {
    errors.push("Password must be at least 8 characters.");
  }
  if (password !== confirm) {
    errors.push("Passwords do not match.");
  }

  const box = document.getElementById("jsErrors");
  if (errors.length > 0) {
    e.preventDefault();               // stop the form from submitting
    box.innerHTML = errors.join("<br>");
    box.classList.remove("d-none");   // show the red box
  } else {
    box.classList.add("d-none");
  }
});