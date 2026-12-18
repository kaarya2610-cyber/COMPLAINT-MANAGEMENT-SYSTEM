
<?php

// Prevent PHP warnings from corrupting JSON responses
ini_set("display_errors", "0");
error_reporting(E_ALL);

header("Content-Type: application/json; charset=UTF-8");

function sendResponse($code, $data) {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

try {

    require_once __DIR__ . "/../config/db.php";

    $method = $_SERVER["REQUEST_METHOD"];

    // GET: View or track complaints
    if ($method === "GET") {

        if (isset($_GET["complaint_id"])) {

            $id = trim($_GET["complaint_id"]);

            $stmt = $conn->prepare(
                "SELECT complaint_id, name, category,
                description, status, created_at
                FROM complaints WHERE complaint_id = ?"
            );

            $stmt->execute([$id]);

            $complaint = $stmt->fetch();

            if (!$complaint) {
                sendResponse(404, [
                    "success" => false,
                    "error" => "Complaint not found"
                ]);
            }

            sendResponse(200, [
                "success" => true,
                "data" => $complaint
            ]);

        } else {

            $stmt = $conn->query(
                "SELECT id, complaint_id, name, email,
                category, description, status, created_at
                FROM complaints ORDER BY id DESC"
            );

            sendResponse(200, [
                "success" => true,
                "data" => $stmt->fetchAll()
            ]);
        }
    }

    // POST: Register a complaint
    elseif ($method === "POST") {

        $data = json_decode(
            file_get_contents("php://input"),
            true
        );

        if (!is_array($data)) {
            sendResponse(400, [
                "success" => false,
                "error" => "Invalid JSON data"
            ]);
        }

        $name = trim($data["name"] ?? "");
        $email = trim($data["email"] ?? "");
        $category = trim($data["category"] ?? "");
        $description = trim($data["description"] ?? "");

        if (
            $name === "" ||
            $email === "" ||
            $category === "" ||
            $description === ""
        ) {
            sendResponse(400, [
                "success" => false,
                "error" => "All fields are required"
            ]);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            sendResponse(400, [
                "success" => false,
                "error" => "Invalid email address"
            ]);
        }

        $complaintId = "CMP" . date("Ymd") .
            strtoupper(bin2hex(random_bytes(3)));

        $stmt = $conn->prepare(
            "INSERT INTO complaints
            (complaint_id, name, email, category, description)
            VALUES (?, ?, ?, ?, ?)"
        );

        $stmt->execute([
            $complaintId,
            $name,
            $email,
            $category,
            $description
        ]);

        sendResponse(201, [
            "success" => true,
            "message" => "Complaint submitted successfully",
            "complaint_id" => $complaintId
        ]);
    }

    // PUT: Update complaint status
    elseif ($method === "PUT") {

        $data = json_decode(
            file_get_contents("php://input"),
            true
        );

        if (!is_array($data)) {
            sendResponse(400, [
                "success" => false,
                "error" => "Invalid JSON data"
            ]);
        }

        $id = filter_var(
            $data["id"] ?? null,
            FILTER_VALIDATE_INT
        );

        $status = $data["status"] ?? "";

        $allowedStatuses = [
            "Pending",
            "In Progress",
            "Resolved"
        ];

        if (!$id || !in_array($status, $allowedStatuses, true)) {
            sendResponse(400, [
                "success" => false,
                "error" => "Invalid complaint ID or status"
            ]);
        }

        $stmt = $conn->prepare(
            "UPDATE complaints SET status = ? WHERE id = ?"
        );

        $stmt->execute([$status, $id]);

        if ($stmt->rowCount() === 0) {
            $check = $conn->prepare(
                "SELECT id FROM complaints WHERE id = ?"
            );

            $check->execute([$id]);

            if (!$check->fetch()) {
                sendResponse(404, [
                    "success" => false,
                    "error" => "Complaint not found"
                ]);
            }
        }

        sendResponse(200, [
            "success" => true,
            "message" => "Complaint status updated successfully"
        ]);
    }

    else {
        sendResponse(405, [
            "success" => false,
            "error" => "Method not allowed"
        ]);
    }

} catch (Throwable $e) {

    error_log($e->getMessage());

    sendResponse(500, [
        "success" => false,
        "error" => "Server error. Check the PHP error log."
    ]);
}
?>
