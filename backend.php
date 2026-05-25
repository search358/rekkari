<?php
// backend.php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Define data source repositories securely on the server side
define('KEYS_URL', 'https://raw.githubusercontent.com/search358/db/main/access_keys_v3.txt');
define('DB_URL_TEMPLATE', 'https://raw.githubusercontent.com/search358/db/refs/heads/main/combined_%d.txt');

$action = $_GET['action'] ?? '';

// 1. Validate Access Key Server-Side
if ($action === 'verify') {
    $inputData = json_decode(file_get_contents('php://input'), true);
    $inputKey = trim($inputData['key'] ?? $_POST['key'] ?? '');
    
    if (!$inputKey) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Key sequence required']);
        exit;
    }

    $keys = file(KEYS_URL, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    
    if ($keys !== false && in_array($inputKey, $keys)) {
        echo json_encode(['status' => 'success']);
    } else {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Invalid access key string.']);
    }
    exit;
}

// 2. Query and Stream Database Shards Server-Side
if ($action === 'search') {
    $query = $_GET['q'] ?? '';
    if (!$query) { 
        echo json_encode(['results' => []]); 
        exit; 
    }
    
    $results = [];
    $terms = explode(' ', strtolower($query));
    
    for ($i = 1; $i <= 20; $i++) {
        $lines = file(sprintf(DB_URL_TEMPLATE, $i), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) continue;

        foreach ($lines as $line) {
            $match = true;
            foreach ($terms as $term) {
                if (stripos($line, $term) === false) { 
                    $match = false; 
                    break; 
                }
            }
            if ($match) {
                $results[] = $line;
                if (count($results) >= 250) break 2;
            }
        }
    }
    echo json_encode(['results' => $results]);
    exit;
}
?>