<?php
// Set response type to JSON
header('Content-Type: application/json');

// Allow CORS (for dev/demo purposes, adjust in production)
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Path to log file
$log_file = __DIR__ . '/../tickets.log';

// Function to log request data
function log_request($log_file, $data) {
    $log_entry = date('Y-m-d H:i:s') . " | " . json_encode($data) . PHP_EOL;
    file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
}

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    echo json_encode(['error' => 'Only POST requests are allowed.']);
    exit;
}

// Read the raw input
$input = file_get_contents('php://input');

// Try to decode JSON
$data = json_decode($input, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400); // Bad Request
    echo json_encode(['error' => 'Invalid JSON data received.']);
    exit;
}

// Log the request data
log_request($log_file, $data);

// === Append here: Save to SQLite ===

// Path to SQLite DB file
$db_path = __DIR__ . '/../dbticket.sdb';

try {
    // Connect to SQLite
    $pdo = new PDO('sqlite:' . $db_path);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Create table if not exists
    $create_table_sql = "CREATE TABLE IF NOT EXISTS tblticket (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        category TEXT,
        urgency TEXT,
        description TEXT,
        attachment TEXT,
        created_at TEXT
    )";
    $pdo->exec($create_table_sql);

    // Prepare insert statement
    $stmt = $pdo->prepare("INSERT INTO tblticket (category, urgency, description, attachment, created_at)
        VALUES (:category, :urgency, :description, :attachment, :created_at)");

    // Bind parameters
    $stmt->bindValue(':category', $data['category'] ?? null, PDO::PARAM_STR);
    $stmt->bindValue(':urgency', $data['urgency'] ?? null, PDO::PARAM_STR);
    $stmt->bindValue(':description', $data['description'] ?? null, PDO::PARAM_STR);
    $stmt->bindValue(':attachment', $data['attachment'] ?? null, PDO::PARAM_STR);
    $stmt->bindValue(':created_at', date('Y-m-d H:i:s'), PDO::PARAM_STR);

    // Execute insert
    $stmt->execute();

    // Get the inserted ticket ID
    $ticket_id = $pdo->lastInsertId();

} catch (PDOException $e) {
    http_response_code(500); // Internal Server Error
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    exit;
}

// Respond with a success message and echo back the received data
echo json_encode([
    'status' => 'success',
    'message' => 'Ticket data received, logged, and saved to database.',
    'ticket_id' => $ticket_id,
    'data' => $data
]);

