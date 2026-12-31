document.getElementById("loginForm").addEventListener("submit", function (e) {
  const login = document.getElementById("login").value.trim();
  const password = document.getElementById("password").value;

  const errors = [];

  if (login === "") {
    errors.push("Please enter your username or email.");
  }
  if (password === "") {
    errors.push("Please enter your password.");
  }

  const box = document.getElementById("jsErrors");
  if (errors.length > 0) {
    e.preventDefault();
    box.innerHTML = errors.join("<br>");
    box.classList.remove("d-none");
  } else {
    box.classList.add("d-none");
  }
});