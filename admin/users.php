<?php
include_once "../includes/auth.php";
require_admin();
include "../includes/db.php";

$districts = ["Pekan", "Kuantan", "Gambang"];

/* ---------- Handle actions (POST) ---------- */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";
    $targetId = (int)($_POST["user_id"] ?? 0);

    if ($targetId === (int)$_SESSION["user_id"]) {
        $_SESSION["flash"] = ["danger", "You cannot change or delete your own account here."];
    } elseif ($action === "role") {
        $newRole = $_POST["role"] ?? "";
        if (in_array($newRole, ["admin", "user"], true)) {
            $stmt = mysqli_prepare($conn, "UPDATE users SET role = ? WHERE user_id = ?");
            mysqli_stmt_bind_param($stmt, "si", $newRole, $targetId);
            mysqli_stmt_execute($stmt);
            $_SESSION["flash"] = ["success", "Role updated."];
        } else {
            $_SESSION["flash"] = ["danger", "Invalid role."];
        }
    } elseif ($action === "delete") {
        $stmt = mysqli_prepare($conn, "DELETE FROM users WHERE user_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $targetId);
        mysqli_stmt_execute($stmt);
        $_SESSION["flash"] = ["success", "User deleted."];
    }
    header("Location: users.php");
    exit();
}

$flash = $_SESSION["flash"] ?? null;
unset($_SESSION["flash"]);

/* ---------- Search and filter (GET) ---------- */
$q = trim($_GET["q"] ?? "");
$roleFilter = $_GET["role"] ?? "";
$districtFilter = $_GET["district"] ?? "";

$sql = "SELECT user_id, username, email, role, district, created_at FROM users WHERE 1=1";
$types = "";
$params = [];

if ($q !== "") {
    $sql .= " AND (username LIKE ? OR email LIKE ?)";
    $like = "%" . $q . "%";
    $types .= "ss";
    $params[] = $like;
    $params[] = $like;
}
if (in_array($roleFilter, ["admin", "user"], true)) {
    $sql .= " AND role = ?";
    $types .= "s";
    $params[] = $roleFilter;
}
if (in_array($districtFilter, $districts, true)) {
    $sql .= " AND district = ?";
    $types .= "s";
    $params[] = $districtFilter;
}
$sql .= " ORDER BY user_id";

$stmt = mysqli_prepare($conn, $sql);
if ($types !== "") {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manage Users - FoodShare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<?php include "../includes/navbar.php"; ?>

<div class="container my-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0">Manage Users</h2>
        <a href="dashboard.php" class="btn btn-outline-secondary btn-sm">Back to dashboard</a>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?php echo $flash[0]; ?>"><?php echo htmlspecialchars($flash[1]); ?></div>
    <?php endif; ?>

    <form method="get" class="row g-2 mb-3">
        <div class="col-md-4">
            <input type="text" name="q" class="form-control" placeholder="Search username or email"
                   value="<?php echo htmlspecialchars($q); ?>">
        </div>
        <div class="col-md-3">
            <select name="role" class="form-select">
                <option value="">All roles</option>
                <option value="admin" <?php if ($roleFilter === "admin") echo "selected"; ?>>Admin</option>
                <option value="user" <?php if ($roleFilter === "user") echo "selected"; ?>>User</option>
            </select>
        </div>
        <div class="col-md-3">
            <select name="district" class="form-select">
                <option value="">All districts</option>
                <?php foreach ($districts as $d): ?>
                    <option value="<?php echo $d; ?>" <?php if ($districtFilter === $d) echo "selected"; ?>><?php echo $d; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-grid">
            <button type="submit" class="btn btn-success">Search</button>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-striped align-middle">
            <thead class="table-success">
                <tr>
                    <th>ID</th><th>Username</th><th>Email</th><th>District</th>
                    <th>Role</th><th>Registered</th><th>Delete</th>
                </tr>
            </thead>
            <tbody>
            <?php if (mysqli_num_rows($result) === 0): ?>
                <tr><td colspan="7" class="text-center text-muted">No users found.</td></tr>
            <?php endif; ?>
            <?php while ($u = mysqli_fetch_assoc($result)): ?>
                <?php $isSelf = ((int)$u["user_id"] === (int)$_SESSION["user_id"]); ?>
                <tr>
                    <td><?php echo (int)$u["user_id"]; ?></td>
                    <td>
                        <?php echo htmlspecialchars($u["username"]); ?>
                        <?php if ($isSelf) echo '<span class="badge bg-secondary">you</span>'; ?>
                    </td>
                    <td><?php echo htmlspecialchars($u["email"]); ?></td>
                    <td><?php echo htmlspecialchars($u["district"] ?? "-"); ?></td>
                    <td>
                        <?php if ($isSelf): ?>
                            <?php echo htmlspecialchars($u["role"]); ?>
                        <?php else: ?>
                            <form method="post" class="d-flex gap-1">
                                <input type="hidden" name="action" value="role">
                                <input type="hidden" name="user_id" value="<?php echo (int)$u["user_id"]; ?>">
                                <select name="role" class="form-select form-select-sm">
                                    <option value="user" <?php if ($u["role"] === "user") echo "selected"; ?>>user</option>
                                    <option value="admin" <?php if ($u["role"] === "admin") echo "selected"; ?>>admin</option>
                                </select>
                                <button type="submit" class="btn btn-sm btn-outline-success">Save</button>
                            </form>
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($u["created_at"]); ?></td>
                    <td>
                        <?php if (!$isSelf): ?>
                            <form method="post"
                                  onsubmit="return confirm('Delete this user? Their listings and requests will also be deleted.');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="user_id" value="<?php echo (int)$u["user_id"]; ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>