<?php
function getAllInstructors() {
    $pdo = getPDO();
    $stmt = $pdo->query("
        SELECT i.*, d.name as department_name,
        (SELECT COUNT(*) FROM instructor_availability ia WHERE ia.instructor_id = i.id AND ia.is_available = 1) as availability_count
        FROM instructors i
        LEFT JOIN departments d ON i.department_id = d.id
        ORDER BY i.name
    ");
    json_response($stmt->fetchAll());
}

function createInstructor() {
    $body = get_body();
    if (empty($body['name']) || empty($body['email'])) json_response(['error' => 'Missing fields'], 400);

    $pdo = getPDO();
    $stmt = $pdo->prepare("
        INSERT INTO instructors (name, email, department_id, max_hours_per_week) 
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([
        $body['name'],
        $body['email'],
        $body['department_id'],
        $body['max_hours_per_week'] ?? 20
    ]);

    json_response(['id' => $pdo->lastInsertId()], 201);
}

function updateInstructor($id) {
    $body = get_body();
    $pdo = getPDO();
    $fields = [];
    $params = [];
    foreach ($body as $key => $value) {
        if (in_array($key, ['name', 'email', 'department_id', 'max_hours_per_week'])) {
            $fields[] = "$key = ?";
            $params[] = $value;
        }
    }
    
    if (empty($fields)) json_response(['error' => 'No valid fields to update'], 400);
    $params[] = $id;
    
    $stmt = $pdo->prepare("UPDATE instructors SET " . implode(', ', $fields) . " WHERE id = ?");
    $stmt->execute($params);
    json_response(['success' => true]);
}

function deleteInstructor($id) {
    $pdo = getPDO();
    // Dependency check
    $check = $pdo->prepare("SELECT id FROM course_offerings WHERE instructor_id = ? LIMIT 1");
    $check->execute([$id]);
    if ($check->fetch()) {
        json_response(['error' => 'Instructor has active course offerings'], 409);
    }
    
    $stmt = $pdo->prepare("DELETE FROM instructors WHERE id = ?");
    $stmt->execute([$id]);
    json_response(['success' => true]);
}
