<?php
function getAvailability($instructor_id) {
    $pdo = getPDO();
    
    // Fetch all timeslots
    $all_slots = $pdo->query("SELECT id FROM timeslots ORDER BY day, period")->fetchAll(PDO::FETCH_COLUMN);
    
    // Fetch instructor's blocked slots
    $blocked_stmt = $pdo->prepare("SELECT timeslot_id FROM instructor_availability WHERE instructor_id = ? AND is_available = 0");
    $blocked_stmt->execute([$instructor_id]);
    $blocked_slots = $blocked_stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $availability = [];
    foreach ($all_slots as $slot_id) {
        $availability[] = [
            'timeslot_id' => $slot_id,
            'is_available' => !in_array($slot_id, $blocked_slots) ? 1 : 0
        ];
    }
    
    json_response($availability);
}

function saveAvailability($instructor_id) {
    $body = get_body();
    if (empty($body['slots'])) json_response(['error' => 'Missing slots data'], 400);

    $pdo = getPDO();
    $pdo->beginTransaction();
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO instructor_availability (instructor_id, timeslot_id, is_available) 
            VALUES (?, ?, ?) 
            ON DUPLICATE KEY UPDATE is_available = VALUES(is_available)
        ");
        
        foreach ($body['slots'] as $slot) {
            $stmt->execute([
                $instructor_id,
                $slot['timeslot_id'],
                $slot['is_available']
            ]);
        }
        
        $pdo->commit();
        json_response(['success' => true]);
    } catch (Exception $e) {
        $pdo->rollBack();
        json_response(['error' => $e->getMessage()], 500);
    }
}
