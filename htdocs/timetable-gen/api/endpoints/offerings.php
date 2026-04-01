<?php
function getAllOfferings() {
    $pdo = getPDO();
    $semester = $_GET['semester'] ?? null;
    $year = $_GET['year'] ?? null;
    $department_id = $_GET['department_id'] ?? null;

    $sql = "
        SELECT co.*, 
               c.code as course_code, c.name as course_name, 
               s.name as section_name, 
               i.name as instructor_name
        FROM course_offerings co
        JOIN courses c ON co.course_id = c.id
        JOIN sections s ON co.section_id = s.id
        JOIN instructors i ON co.instructor_id = i.id
        WHERE 1=1
    ";
    $params = [];
    if ($semester) { $sql .= " AND co.semester = ?"; $params[] = $semester; }
    if ($year) { $sql .= " AND co.year = ?"; $params[] = $year; }
    if ($department_id) { $sql .= " AND c.department_id = ?"; $params[] = $department_id; }

    $sql .= " ORDER BY co.year DESC, co.semester, co.section_id";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    json_response($stmt->fetchAll());
}

function createOffering() {
    $body = get_body();
    $pdo = getPDO();
    
    // Validate
    if (empty($body['course_id']) || empty($body['section_id']) || empty($body['instructor_id'])) {
        json_response(['error' => 'Missing fields'], 400);
    }
    
    // Check for duplicate offering
    $check = $pdo->prepare("
        SELECT id FROM course_offerings 
        WHERE course_id = ? AND section_id = ? AND semester = ? AND year = ?
    ");
    $check->execute([$body['course_id'], $body['section_id'], $body['semester'], $body['year']]);
    if ($check->fetch()) {
        json_response(['error' => 'Course already offered for this section in this term'], 409);
    }

    $stmt = $pdo->prepare("
        INSERT INTO course_offerings (course_id, section_id, instructor_id, semester, year) 
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $body['course_id'],
        $body['section_id'],
        $body['instructor_id'],
        $body['semester'],
        $body['year']
    ]);
    
    json_response(['id' => $pdo->lastInsertId()], 201);
}

function deleteOffering($id) {
    $pdo = getPDO();
    // Dependency check
    $check = $pdo->prepare("SELECT id FROM timetable_entries WHERE offering_id = ? LIMIT 1");
    $check->execute([$id]);
    if ($check->fetch()) json_response(['error' => 'Offering has active timetable entries'], 409);

    $stmt = $pdo->prepare("DELETE FROM course_offerings WHERE id = ?");
    $stmt->execute([$id]);
    json_response(['success' => true]);
}
