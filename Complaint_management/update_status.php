
<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["admin_id"])) {
    http_response_code(401);
    exit("Unauthorized access");
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Method not allowed");
}

$csrf = $_POST["csrf"] ?? "";

if (!hash_equals($_SESSION["csrf"] ?? "", $csrf)) {
    http_response_code(403);
    exit("Invalid request");
}

$id = trim($_POST["complaint_id"] ?? "");
$status = trim($_POST["status"] ?? "");

$allowed = ["Pending", "In Progress", "Resolved"];

if ($id === "" || !in_array($status, $allowed, true)) {
    http_response_code(422);
    exit("Invalid complaint details");
}

$stmt = $conn->prepare(
    "UPDATE complaints SET status = ? WHERE complaint_id = ?"
);

$stmt->bind_param("ss", $status, $id);
$stmt->execute();

if ($stmt->affected_rows >= 0) {
    header("Location: admin.php");
    exit;
}

http_response_code(500);
echo "Unable to update complaint.";

$stmt->close();
$conn->close();
?>
