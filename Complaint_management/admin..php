
<?php
session_start();
require_once "db.php";

$error = "";

if (isset($_GET["logout"])) {
    session_destroy();
    header("Location: admin.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["login"])) {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = $conn->prepare(
        "SELECT id, password FROM admins WHERE username = ?"
    );
    $stmt->bind_param("s", $username);
    $stmt->execute();

    $admin = $stmt->get_result()->fetch_assoc();

    if ($admin && password_verify($password, $admin["password"])) {
        session_regenerate_id(true);
        $_SESSION["admin_id"] = $admin["id"];
        $_SESSION["csrf"] = bin2hex(random_bytes(32));

        header("Location: admin.php");
        exit;
    } else {
        $error = "Invalid username or password";
    }
}

if (!isset($_SESSION["admin_id"])) {
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Login</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <h2>Admin Login</h2>

    <?php if ($error): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST">
        <input type="text" name="username"
               placeholder="Username" required>

        <input type="password" name="password"
               placeholder="Password" required>

        <button type="submit" name="login">Login</button>
    </form>

    <p><a href="index.html">Back to Home</a></p>
</div>
</body>
</html>
<?php
exit;
}

$result = $conn->query(
    "SELECT * FROM complaints ORDER BY created_at DESC"
);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <div class="logo">⚡ PowerCare Admin</div>
    <nav>
        <a href="index.html">Home</a>
        <a href="admin.php?logout=1">Logout</a>
    </nav>
</header>

<div class="container" style="max-width:1100px;">
    <h2>Complaint Dashboard</h2>

    <p>Total Complaints:
        <strong><?= $result->num_rows ?></strong>
    </p>

    <div style="overflow-x:auto;">
    <table border="1" cellpadding="10" cellspacing="0"
           width="100%">
        <tr>
            <th>ID</th>
            <th>Customer</th>
            <th>Category</th>
            <th>Description</th>
            <th>Status</th>
            <th>Update</th>
        </tr>

        <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
            <td><?= htmlspecialchars($row["complaint_id"]) ?></td>
            <td><?= htmlspecialchars($row["name"]) ?></td>
            <td><?= htmlspecialchars($row["category"]) ?></td>
            <td><?= htmlspecialchars($row["description"]) ?></td>
            <td><?= htmlspecialchars($row["status"]) ?></td>
            <td>
                <form action="update_status.php" method="POST">
                    <input type="hidden" name="csrf"
                           value="<?= htmlspecialchars($_SESSION["csrf"]) ?>">

                    <input type="hidden" name="complaint_id"
                           value="<?= htmlspecialchars($row["complaint_id"]) ?>">

                    <select name="status" required>
                        <option value="Pending">Pending</option>
                        <option value="In Progress">In Progress</option>
                        <option value="Resolved">Resolved</option>
                    </select>

                    <button type="submit">Update</button>
                </form>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
    </div>
</div>

</body>
</html>
<?php $conn->close(); ?>
