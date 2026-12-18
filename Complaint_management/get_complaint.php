
<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "db.php";

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    http_response_code(405);
    echo json_encode(["message" => "Method not allowed"]);
    exit;
}

$id = trim($_GET["id"] ?? "");

if ($id === "") {
    http_response_code(400);
    echo json_encode(["message" => "Complaint ID is required"]);
    exit;
}

$stmt = $conn->prepare(
    "SELECT complaint_id, name, category, status, created_at
     FROM complaints WHERE complaint_id = ?"
);

$stmt->bind_param("s", $id);
$stmt->execute();

$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    echo json_encode($row);
} else {
    http_response_code(404);
    echo json_encode(["message" => "Complaint not found"]);
}

$stmt->close();
$conn->close();
?>
