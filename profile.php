<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
require_once "config.php";

$input = json_decode(file_get_contents("php://input"), true);

$user_id = intval($input['user_id'] ?? 0);

if (empty($user_id)) {
    echo json_encode([
        "success" => false,
        "message" => "User ID is required"
    ]);
    exit;
}

// Fetch user details safely with proper escaping
$stmt = $conn->prepare("SELECT username, email, profile_image FROM users WHERE id = ? LIMIT 1");
if (!$stmt) {
    echo json_encode([
        "success" => false,
        "message" => "Prepare failed: " . $conn->error
    ]);
    exit;
}

$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $result->num_rows === 1) {
    $data = $result->fetch_assoc();

    // Construct full image URL - use ngrok for remote access
    $imageURL = "";
    if (!empty($data['profile_image'])) {
        // Return the full URL using ngrok for mobile access
        $ngrokUrl = "https://cultureless-identifiable-lael.ngrok-free.dev";
        $imageURL = $ngrokUrl . "/inkverse/inkverse/uploads/profile/" . htmlspecialchars($data['profile_image']);
    }

    echo json_encode([
        "success" => true,
        "data" => [
            "id" => $user_id,
            "username" => htmlspecialchars($data['username']),
            "email" => htmlspecialchars($data['email']),
            "profile_image_url" => $imageURL
        ]
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "User not found"
    ]);
}

$stmt->close();

