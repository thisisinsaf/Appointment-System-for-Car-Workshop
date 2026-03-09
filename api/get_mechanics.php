<?php
// Allow AJAX requests
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');


require_once '../config/db.php';

// GET the date sent from the frontend

$date = isset($_GET['date']) ? trim($_GET['date']) : '';

// Validate the date
if (empty($date)) {
    echo json_encode([
        'success' => false,
        'message' => 'No date provided.'
    ]);
    exit;
}

//if it's a valid date format 
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid date format.'
    ]);
    exit;
}


// QUERY: Get all mechanics + their booking
// count on the selected date

$sql = "
    SELECT 
        m.mechanic_id,
        m.name,
        m.specialization,
        COUNT(a.appointment_id) AS booked_slots,
        (4 - COUNT(a.appointment_id))  AS free_slots
    FROM mechanics m
    LEFT JOIN appointments a 
        ON m.mechanic_id = a.mechanic_id 
        AND a.appointment_date = :date
    GROUP BY m.mechanic_id, m.name, m.specialization
    ORDER BY m.mechanic_id ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute([':date' => $date]);
$mechanics = $stmt->fetchAll();


// RETURN the result as JSON
echo json_encode([
    'success'   => true,
    'date'      => $date,
    'mechanics' => $mechanics
]);
exit;
?>