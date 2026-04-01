<?php
function getAllRooms() {
    $pdo = getPDO();
    $stmt = $pdo->query("SELECT * FROM rooms ORDER BY name");
    json_response($stmt->fetchAll());
}

function createRoom() {
    $body = get_body();
    if (empty($body['name'])) json_response(['error' => 'Missing roommate name'], 400);

    $pdo = getPDO();
    $stmt = $pdo->prepare("INSERT INTO rooms (name, capacity, type) VALUES (?, ?, ?)");
    $stmt->execute([
        $body['name'],
        $body['capacity'] ?? 30,
        $body['type'] ?? 'lecture'
    ]);
    json_response(['id' => $pdo->lastInsertId()], 201);
}

function updateRoom($id) {
    $body = get_body();
    $pdo = getPDO();
    $fields = [];
    $params = [];
    foreach ($body as $key => $value) {
        if (in_array($key, ['name', 'capacity', 'type'])) {
            $fields[] = "$key = ?";
            $params[] = $value;
        }
    }
    if (empty($fields)) json_response(['error' => 'No fields'], 400);
    $params[] = $id;
    $stmt = $pdo->prepare("UPDATE rooms SET " . implode(', ', $fields) . " WHERE id = ?");
    $stmt->execute($params);
    json_response(['success' => true]);
}

function deleteRoom($id) {
    $pdo = getPDO();
    // Dependency check
    $check = $pdo->prepare("SELECT id FROM timetable_entries WHERE room_id = ? LIMIT 1");
    $check->execute([$id]);
    if ($check->fetch()) json_response(['error' => 'Room used in existing timetable'], 409);
    
    $stmt = $pdo->prepare("DELETE FROM rooms WHERE id = ?");
    $stmt->execute([$id]);
    json_response(['success' => true]);
}
