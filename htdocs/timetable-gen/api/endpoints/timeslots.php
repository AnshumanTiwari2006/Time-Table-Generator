<?php
function getAllTimeslots() {
    $pdo = getPDO();
    $stmt = $pdo->query("
        SELECT id, day, period, start_time, end_time 
        FROM timeslots 
        ORDER BY FIELD(day, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), period
    ");
    json_response($stmt->fetchAll());
}
