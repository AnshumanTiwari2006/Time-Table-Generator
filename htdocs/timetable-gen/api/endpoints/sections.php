<?php
function getAllSections() {
    $pdo = getPDO();
    $stmt = $pdo->query("
        SELECT s.*, d.name as department_name 
        FROM sections s 
        JOIN departments d ON s.department_id = d.id 
        ORDER BY s.year DESC, s.semester, s.name
    ");
    json_response($stmt->fetchAll());
}

function createSection() {
    $body = get_body();
    $pdo = getPDO();
    $stmt = $pdo->prepare("
        INSERT INTO sections (name, department_id, semester, year, student_count) 
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $body['name'],
        $body['department_id'],
        $body['semester'],
        $body['year'],
        $body['student_count'] ?? 30
    ]);
    json_response(['id' => $pdo->lastInsertId()], 201);
}

function updateSection($id) {
    $body = get_body();
    $pdo = getPDO();
    $fields = [];
    $params = [];
    foreach ($body as $key => $value) {
        if (in_array($key, ['name', 'department_id', 'semester', 'year', 'student_count'])) {
            $fields[] = "$key = ?";
            $params[] = $value;
        }
    }
    if (empty($fields)) json_response(['error' => 'No valid fields'], 400);
    $params[] = $id;
    $stmt = $pdo->prepare("UPDATE sections SET " . implode(', ', $fields) . " WHERE id = ?");
    $stmt->execute($params);
    json_response(['success' => true]);
}

function deleteSection($id) {
    $pdo = getPDO();
    // Dependency check
    $check = $pdo->prepare("SELECT id FROM course_offerings WHERE section_id = ? LIMIT 1");
    $check->execute([$id]);
    if ($check->fetch()) json_response(['error' => 'Section has active offerings'], 409);

    $stmt = $pdo->prepare("DELETE FROM sections WHERE id = ?");
    $stmt->execute([$id]);
    json_response(['success' => true]);
}
