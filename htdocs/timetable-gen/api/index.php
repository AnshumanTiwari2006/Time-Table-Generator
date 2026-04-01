<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/helpers/response.php';

// Handle CORS preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    http_response_code(200);
    exit;
}

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = str_replace('/timetable-gen/api', '', $uri);
$method = $_SERVER['REQUEST_METHOD'];

// Simple routing logic
$parts = explode('/', trim($path, '/'));
$resource = $parts[0] ?? '';
$id = $parts[1] ?? null;
$sub_resource = $parts[2] ?? null;

switch ($resource) {
    case 'auth':
        require_once __DIR__ . '/endpoints/auth.php';
        if ($id === 'login' && $method === 'POST') login();
        if ($id === 'logout' && $method === 'POST') logout();
        if ($id === 'check' && $method === 'GET') check();
        break;

    case 'courses':
        require_once __DIR__ . '/endpoints/courses.php';
        if (!$id && $method === 'GET') getAll();
        if (!$id && $method === 'POST') { require_auth(); create(); }
        if ($id && $method === 'PUT') { require_auth(); update($id); }
        if ($id && $method === 'DELETE') { require_auth(); delete($id); }
        break;

    case 'instructors':
        require_once __DIR__ . '/endpoints/instructors.php';
        if (!$id && $method === 'GET') getAllInstructors();
        if (!$id && $method === 'POST') { require_auth(); createInstructor(); }
        if ($id && !$sub_resource && $method === 'PUT') { require_auth(); updateInstructor($id); }
        if ($id && !$sub_resource && $method === 'DELETE') { require_auth(); deleteInstructor($id); }
        
        // Availability
        if ($id && $sub_resource === 'availability') {
            require_once __DIR__ . '/endpoints/availability.php';
            if ($method === 'GET') getAvailability($id);
            if ($method === 'POST') { require_auth(); saveAvailability($id); }
        }
        break;

    case 'rooms':
        require_once __DIR__ . '/endpoints/rooms.php';
        if (!$id && $method === 'GET') getAllRooms();
        if (!$id && $method === 'POST') { require_auth(); createRoom(); }
        if ($id && $method === 'PUT') { require_auth(); updateRoom($id); }
        if ($id && $method === 'DELETE') { require_auth(); deleteRoom($id); }
        break;

    case 'sections':
        require_once __DIR__ . '/endpoints/sections.php';
        if (!$id && $method === 'GET') getAllSections();
        if (!$id && $method === 'POST') { require_auth(); createSection(); }
        if ($id && $method === 'PUT') { require_auth(); updateSection($id); }
        if ($id && $method === 'DELETE') { require_auth(); deleteSection($id); }
        break;

    case 'timeslots':
        require_once __DIR__ . '/endpoints/timeslots.php';
        if ($method === 'GET') getAllTimeslots();
        break;

    case 'offerings':
        require_once __DIR__ . '/endpoints/offerings.php';
        if (!$id && $method === 'GET') getAllOfferings();
        if (!$id && $method === 'POST') { require_auth(); createOffering(); }
        if ($id && $method === 'DELETE') { require_auth(); deleteOffering($id); }
        break;

    case 'generate':
        require_once __DIR__ . '/endpoints/generate.php';
        if ($method === 'POST' && !$id) { require_auth(); runGenerate(); }
        if ($method === 'POST' && $id === 'save') { require_auth(); saveGenerate(); }
        break;

    case 'snapshots':
        require_once __DIR__ . '/endpoints/snapshots.php';
        if (!$id && $method === 'GET') getAllSnapshots();
        if ($id && $method === 'GET') getOneSnapshot($id);
        if ($id && $method === 'DELETE') { require_auth(); deleteSnapshot($id); }
        if ($id && $sub_resource === 'activate' && $method === 'POST') { require_auth(); activateSnapshot($id); }
        break;

    case 'timetable':
        if ($id === 'entries' && $sub_resource && $method === 'PATCH') {
            require_once __DIR__ . '/endpoints/timetable.php';
            require_auth(); 
            updateEntry($sub_resource);
        }
        break;

    case 'departments':
        // Helper to get departments for selects
        $pdo = getPDO();
        $stmt = $pdo->query("SELECT * FROM departments ORDER BY name");
        json_response($stmt->fetchAll());
        break;
}

json_response(['error' => 'Endpoint not found: ' . $path], 404);
