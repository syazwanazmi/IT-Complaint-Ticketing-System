<?php
// Set response type to JSON
header('Content-Type: application/json');

// Allow CORS for development/demo
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-API-KEY');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// ====== CONFIGURATION ======
define('ADMIN_API_KEY', 'CHANGE_THIS_TO_A_STRONG_KEY'); // <-- Set your admin API key here
$db_path = __DIR__ . '/../dbticket.sdb';

// ====== API KEY CHECK ======
$headers = getallheaders();
$apiKey = '';
if (isset($headers['X-API-KEY'])) {
    $apiKey = $headers['X-API-KEY'];
} else if (isset($headers['x-api-key'])) {
    $apiKey = $headers['x-api-key'];
} else if (isset($_GET['api_key'])) { // fallback to GET param
    $apiKey = $_GET['api_key'];
}

if ($apiKey !== ADMIN_API_KEY) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized: Invalid or missing API key.']);
    exit;
}

// ====== ONLY ALLOW GET ======
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405); // Method Not Allowed
    echo json_encode(['error' => 'Only GET requests are allowed.']);
    exit;
}

// ====== READ TICKETS FROM SQLITE ======
try {
    $pdo = new PDO('sqlite:' . $db_path);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Ensure table exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS tblticket (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        category TEXT,
        urgency TEXT,
        description TEXT,
        attachment TEXT,
        created_at TEXT
    )");

    // Fetch all tickets (newest first)
    $stmt = $pdo->query("SELECT * FROM tblticket ORDER BY created_at DESC, id DESC");
    $tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'status' => 'success',
        'tickets' => $tickets,
        'count' => count($tickets)
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}

