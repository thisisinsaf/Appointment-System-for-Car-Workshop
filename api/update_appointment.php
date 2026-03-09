<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../config/db.php';

// Only accept POST requests

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method.'
    ]);
    exit;
}


//  Collect data
$appointment_id = trim($_POST['appointment_id'] ?? '');
$new_date       = trim($_POST['appointment_date'] ?? '');
$new_mechanic   = trim($_POST['mechanic_id'] ?? '');


// STEP C: Validate all fields present
if (empty($appointment_id) || empty($new_date) || empty($new_mechanic)) {
    echo json_encode([
        'success' => false,
        'message' => 'All fields are required.'
    ]);
    exit;
}


// Check appointment exists & get
// the client's phone for duplicate check

$stmt = $pdo->prepare("
    SELECT appointment_id, phone 
    FROM appointments 
    WHERE appointment_id = :id
");
$stmt->execute([':id' => $appointment_id]);
$existing = $stmt->fetch();

if (!$existing) {
    echo json_encode([
        'success' => false,
        'message' => 'Appointment not found.'
    ]);
    exit;
}


// Check the client doesn't already
// have a different appointment on the new date
$stmt = $pdo->prepare("
    SELECT appointment_id 
    FROM appointments 
    WHERE phone = :phone 
    AND appointment_date = :date
    AND appointment_id != :current_id
");
$stmt->execute([
    ':phone'      => $existing['phone'],
    ':date'       => $new_date,
    ':current_id' => $appointment_id
]);

if ($stmt->fetch()) {
    echo json_encode([
        'success' => false,
        'message' => 'This client already has an appointment on the new date.'
    ]);
    exit;
}


//  Check new mechanic is not fully
// booked on the new date

$stmt = $pdo->prepare("
    SELECT COUNT(*) AS total 
    FROM appointments 
    WHERE mechanic_id = :mechanic_id 
    AND appointment_date = :date
    AND appointment_id != :current_id
");
$stmt->execute([
    ':mechanic_id' => $new_mechanic,
    ':date'        => $new_date,
    ':current_id'  => $appointment_id
]);
$row = $stmt->fetch();

if ((int)$row['total'] >= 4) {
    echo json_encode([
        'success' => false,
        'message' => 'The selected mechanic is fully booked on that date.'
    ]);
    exit;
}


//  if all good — Update the record
$stmt = $pdo->prepare("
    UPDATE appointments 
    SET appointment_date = :date,
        mechanic_id = :mechanic_id
    WHERE appointment_id = :id
");
$stmt->execute([
    ':date'        => $new_date,
    ':mechanic_id' => $new_mechanic,
    ':id'          => $appointment_id
]);

echo json_encode([
    'success' => true,
    'message' => 'Appointment updated successfully!'
]);
exit;
?>
```

---
