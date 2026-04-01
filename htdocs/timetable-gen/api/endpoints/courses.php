<?php
function getAll() {
    $pdo = getPDO();
    $stmt = $pdo->query("
        SELECT c.*, d.name as department_name 
        FROM courses c 
        JOIN departments d ON c.department_id = d.id 
        ORDER BY c.code
    ");
    json_response($stmt->fetchAll());
}

function create() {
    $body = get_body();
    $required = ['code', 'name', 'department_id', 'credits', 'sessions_per_week'];
    foreach ($required as $f) {
        if (empty($body[$f])) json_response(['error' => "Missing field: $f"], 400);
    }

    $pdo = getPDO();
    $stmt = $pdo->prepare("
        INSERT INTO courses (code, name, department_id, credits, sessions_per_week) 
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $body['code'],
        $body['name'],
        $body['department_id'],
        $body['credits'],
        $body['sessions_per_week']
    ]);

    $id = $pdo->lastInsertId();
    json_response(['id' => $id, ...$body], 201);
}

function update($id) {
    $body = get_body();
    if (empty($body)) json_response(['error' => 'Empty update body'], 400);

    $pdo = getPDO();
    $fields = [];
    $params = [];
    foreach ($body as $key => $value) {
        if (in_array($key, ['code', 'name', 'department_id', 'credits', 'sessions_per_week'])) {
            $fields[] = "$key = ?";
            $params[] = $value;
        }
    }
    
    if (empty($fields)) json_response(['error' => 'No valid fields to update'], 400);
    
    $params[] = $id;
    $stmt = $pdo->prepare("UPDATE courses SET " . implode(', ', $fields) . " WHERE id = ?");
    $stmt->execute($params);
    
    json_response(['success' => true]);
}

function delete($id) {
    $pdo = getPDO();
    // Check for offerings
    $check = $pdo->prepare("SELECT id FROM course_offerings WHERE course_id = ? LIMIT 1");
    $check->execute([$id]);
    if ($check->fetch()) {
        json_response(['error' => 'Cannot delete: course has active offerings'], 409);
    }

    $stmt = $pdo->prepare("DELETE FROM courses WHERE id = ?");
    $stmt->execute([$id]);
    json_response(['success' => true]);
}
