
<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["message" => "Method not allowed"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(["message" => "Invalid JSON data"]);
    exit;
}

$name = trim($data["name"] ?? "");
$email = trim($data["email"] ?? "");
$mobile = trim($data["mobile"] ?? "");
$address = trim($data["address"] ?? "");
$category = trim($data["category"] ?? "");
$description = trim($data["description"] ?? "");

$allowed = [
    "Power Outage",
    "Electricity Bill Issue",
    "Meter Problem",
    "Voltage Fluctuation",
    "Damaged Electric Line",
    "Other"
];

if (
    !$name || !$email || !$mobile || !$address ||
    !$category || !$description ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    !preg_match("/^[0-9]{10}$/", $mobile) ||
    !in_array($category, $allowed, true)
) {
    http_response_code(422);
    echo json_encode(["message" => "Please enter valid details"]);
    exit;
}

if (strlen($name) > 100 || strlen($email) > 100 ||
    strlen($address) > 500 || strlen($description) > 2000) {
    http_response_code(422);
    echo json_encode(["message" => "Input is too long"]);
    exit;
}

$complaint_id = "ELEC" . date("Ymd") . strtoupper(bin2hex(random_bytes(3)));

$stmt = $conn->prepare(
    "INSERT INTO complaints
    (complaint_id, name, email, mobile, address, category, description)
    VALUES (?, ?, ?, ?, ?, ?, ?)"
);

if (!$stmt) {
    http_response_code(500);
    echo json_encode(["message" => "Database error"]);
    exit;
}

$stmt->bind_param(
    "sssssss",
    $complaint_id,
    $name,
    $email,
    $mobile,
    $address,
    $category,
    $description
);

if ($stmt->execute()) {
    http_response_code(201);
    echo json_encode([
        "message" => "Complaint registered successfully!",
        "complaint_id" => $complaint_id
    ]);
} else {
    http_response_code(500);
    echo json_encode(["message" => "Unable to register complaint"]);
}

$stmt->close();
$conn->close();
?>
