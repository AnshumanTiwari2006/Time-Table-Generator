<?php
function runGenerate() {
    $body = get_body();
    $required = ['department_id', 'semester', 'year', 'label'];
    foreach ($required as $f) {
        if (empty($body[$f])) json_response(['error' => "Missing field: $f"], 400);
    }

    $pdo = getPDO();

    // 1. Fetch offerings
    $offering_stmt = $pdo->prepare("
        SELECT co.*, 
               c.code as course_code, c.name as course_name, c.department_id,
               s.name as section_name, s.student_count,
               i.name as instructor_name
        FROM course_offerings co
        JOIN courses c ON co.course_id = c.id
        JOIN sections s ON co.section_id = s.id
        JOIN instructors i ON co.instructor_id = i.id
        WHERE c.department_id = ? AND co.semester = ? AND co.year = ?
    ");
    $offering_stmt->execute([$body['department_id'], $body['semester'], $body['year']]);
    $offerings = $offering_stmt->fetchAll();

    if (empty($offerings)) {
        json_response(['error' => 'No active course offerings found for this department and semester.'], 404);
    }

    // 2. Fetch timeslots
    $timeslots = $pdo->query("SELECT * FROM timeslots ORDER BY FIELD(day, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), period")->fetchAll();

    // 3. Fetch rooms
    $rooms = $pdo->query("SELECT * FROM rooms ORDER BY capacity DESC")->fetchAll();

    // 4. Fetch availability maps for all relevant instructors
    $instructor_ids = array_unique(array_column($offerings, 'instructor_id'));
    $availability = [];
    
    $avail_stmt = $pdo->prepare("SELECT timeslot_id FROM instructor_availability WHERE instructor_id = ? AND is_available = 1");
    
    foreach ($instructor_ids as $inst_id) {
        $avail_stmt->execute([$inst_id]);
        $availability[$inst_id] = $avail_stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    // Return the bundle for the client-side solver
    json_response([
        'offerings' => $offerings,
        'timeslots' => $timeslots,
        'rooms' => $rooms,
        'availability' => $availability,
        'options' => $body['options'] ?? [],
        'meta' => [
            'department_id' => $body['department_id'],
            'semester' => $body['semester'],
            'year' => $body['year'],
            'label' => $body['label']
        ]
    ]);
}

function saveGenerate() {
    $body = get_body();
    if (empty($body['entries']) || empty($body['meta'])) {
        json_response(['error' => 'Missing result data'], 400);
    }

    $meta = $body['meta'];
    $pdo = getPDO();
    $pdo->beginTransaction();

    try {
        // Create snapshot
        $stmt = $pdo->prepare("
            INSERT INTO schedule_snapshots (label, department_id, semester, year, score) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $meta['label'],
            $meta['department_id'],
            $meta['semester'],
            $meta['year'],
            $body['score'] ?? null
        ]);
        $snapshot_id = $pdo->lastInsertId();

        // Bulk insert entries
        $entry_stmt = $pdo->prepare("
            INSERT INTO timetable_entries (snapshot_id, offering_id, timeslot_id, room_id) 
            VALUES (?, ?, ?, ?)
        ");
        
        foreach ($body['entries'] as $entry) {
            $entry_stmt->execute([
                $snapshot_id,
                $entry['offering_id'],
                $entry['timeslot_id'],
                $entry['room_id']
            ]);
        }

        $pdo->commit();
        json_response(['snapshot_id' => $snapshot_id, 'success' => true], 201);
    } catch (Exception $e) {
        $pdo->rollBack();
        json_response(['error' => 'Database failure: ' . $e->getMessage()], 500);
    }
}
