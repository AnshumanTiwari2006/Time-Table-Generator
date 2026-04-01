<?php
function getAllSnapshots() {
    $pdo = getPDO();
    $stmt = $pdo->query("
        SELECT s.*, d.name as department_name, 
        (SELECT COUNT(*) FROM timetable_entries WHERE snapshot_id = s.id) as entry_count 
        FROM schedule_snapshots s
        LEFT JOIN departments d ON s.department_id = d.id
        ORDER BY s.created_at DESC
    ");
    json_response($stmt->fetchAll());
}

function getOneSnapshot($id) {
    $pdo = getPDO();
    // Snapshot metadata
    $stmt = $pdo->prepare("
        SELECT s.*, d.name as department_name 
        FROM schedule_snapshots s
        LEFT JOIN departments d ON s.department_id = d.id
        WHERE s.id = ?
    ");
    $stmt->execute([$id]);
    $snapshot = $stmt->fetch();
    
    if (!$snapshot) json_response(['error' => 'Snapshot not found'], 404);
    
    // Entries
    $entry_stmt = $pdo->prepare("
        SELECT te.*, 
               ts.day, ts.period, ts.start_time, ts.end_time,
               r.name as room_name, r.capacity as room_capacity,
               c.code as course_code, c.name as course_name,
               i.name as instructor_name,
               sec.name as section_name
        FROM timetable_entries te
        JOIN timeslots ts ON te.timeslot_id = ts.id
        JOIN rooms r ON te.room_id = r.id
        JOIN course_offerings co ON te.offering_id = co.id
        JOIN courses c ON co.course_id = c.id
        JOIN instructors i ON co.instructor_id = i.id
        JOIN sections sec ON co.section_id = sec.id
        WHERE te.snapshot_id = ?
    ");
    $entry_stmt->execute([$id]);
    $snapshot['entries'] = $entry_stmt->fetchAll();
    
    json_response($snapshot);
}

function deleteSnapshot($id) {
    $pdo = getPDO();
    $stmt = $pdo->prepare("DELETE FROM schedule_snapshots WHERE id = ?");
    $stmt->execute([$id]);
    json_response(['success' => true]);
}

function activateSnapshot($id) {
    $pdo = getPDO();
    $pdo->beginTransaction();
    try {
        // Find deets
        $curr = $pdo->prepare("SELECT department_id, semester, year FROM schedule_snapshots WHERE id = ?");
        $curr->execute([$id]);
        $meta = $curr->fetch();
        
        if (!$meta) throw new Exception("Snapshot not found");
        
        // Deactivate others for same scope
        $reset = $pdo->prepare("
            UPDATE schedule_snapshots SET is_active = 0 
            WHERE department_id = ? AND semester = ? AND year = ?
        ");
        $reset->execute([$meta['department_id'], $meta['semester'], $meta['year']]);
        
        // Activate current
        $set = $pdo->prepare("UPDATE schedule_snapshots SET is_active = 1 WHERE id = ?");
        $set->execute([$id]);
        
        $pdo->commit();
        json_response(['success' => true]);
    } catch (Exception $e) {
        $pdo->rollBack();
        json_response(['error' => $e->getMessage()], 500);
    }
}
