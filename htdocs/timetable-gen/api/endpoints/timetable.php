<?php
function updateEntry($id) {
    $body = get_body();
    if (empty($body['timeslot_id']) || empty($body['room_id'])) {
        json_response(['error' => 'Missing timeslot or room'], 400);
    }

    $pdo = getPDO();
    
    // Fetch current entry deets
    $curr_stmt = $pdo->prepare("SELECT * FROM timetable_entries WHERE id = ?");
    $curr_stmt->execute([$id]);
    $entry = $curr_stmt->fetch();
    if (!$entry) json_response(['error' => 'Entry not found'], 404);
    
    $sid = $entry['snapshot_id'];
    $tid = (int)$body['timeslot_id'];
    $rid = (int)$body['room_id'];
    
    // 1. Check room conflict in same snapshot
    $room_check = $pdo->prepare("
        SELECT id FROM timetable_entries 
        WHERE snapshot_id = ? AND timeslot_id = ? AND room_id = ? AND id != ?
        LIMIT 1
    ");
    $room_check->execute([$sid, $tid, $rid, $id]);
    if ($room_check->fetch()) {
        json_response(['error' => 'Room conflict: another class is already in this room at this time.'], 409);
    }
    
    // 2. Check instructor conflict in same snapshot
    $offering_stmt = $pdo->prepare("SELECT instructor_id FROM course_offerings WHERE id = ?");
    $offering_stmt->execute([$entry['offering_id']]);
    $instructor_id = $offering_stmt->fetchColumn();
    
    $inst_check = $pdo->prepare("
        SELECT te.id 
        FROM timetable_entries te
        JOIN course_offerings co ON te.offering_id = co.id
        WHERE te.snapshot_id = ? AND te.timeslot_id = ? AND co.instructor_id = ? AND te.id != ?
        LIMIT 1
    ");
    $inst_check->execute([$sid, $tid, $instructor_id, $id]);
    if ($inst_check->fetch()) {
        json_response(['error' => 'Instructor conflict: instructor already has another class at this time.'], 409);
    }
    
    // 3. Check section conflict
    $sec_stmt = $pdo->prepare("SELECT section_id FROM course_offerings WHERE id = ?");
    $sec_stmt->execute([$entry['offering_id']]);
    $section_id = $sec_stmt->fetchColumn();
    
    $sec_check = $pdo->prepare("
        SELECT te.id 
        FROM timetable_entries te
        JOIN course_offerings co ON te.offering_id = co.id
        WHERE te.snapshot_id = ? AND te.timeslot_id = ? AND co.section_id = ? AND te.id != ?
        LIMIT 1
    ");
    $sec_check->execute([$sid, $tid, $section_id, $id]);
    if ($sec_check->fetch()) {
        json_response(['error' => 'Section conflict: this section already has another class at this time.'], 409);
    }

    // Update
    $update = $pdo->prepare("UPDATE timetable_entries SET timeslot_id = ?, room_id = ? WHERE id = ?");
    $update->execute([$tid, $rid, $id]);
    
    json_response(['success' => true]);
}
