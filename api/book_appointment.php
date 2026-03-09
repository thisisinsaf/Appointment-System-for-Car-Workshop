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
//Collect & sanitize form data

$client_name  = trim($_POST['client_name']  ?? '');
$address      = trim($_POST['address']      ?? '');
$phone        = trim($_POST['phone']        ?? '');
$car_license  = trim($_POST['car_license']  ?? '');
$car_engine   = trim($_POST['car_engine']   ?? '');
$date         = trim($_POST['appointment_date'] ?? '');
$mechanic_id  = trim($_POST['mechanic_id']  ?? '');


//Check all fields are filled

$fields = [
    'Full Name'           => $client_name,
    'Address'             => $address,
    'Phone'               => $phone,
    'Car License Number'  => $car_license,
    'Car Engine Number'   => $car_engine,
    'Appointment Date'    => $date,
    'Mechanic'            => $mechanic_id,
];

foreach ($fields as $fieldName => $value) {
    if (empty($value)) {
        echo json_encode([
            'success' => false,
            'message' => "$fieldName is required and cannot be empty."
        ]);
        exit;
    }
}


//  Validate Name
// Only letters and spaces, min 3 characters
if (!preg_match('/^[a-zA-Z\s]{3,}$/', $client_name)) {
    echo json_encode([
        'success' => false,
        'message' => 'Name must be at least 3 characters and contain only letters.'
    ]);
    exit;
}


// Validate Phone
// Digits only after stripping spaces/dashes, 7-15 digits
$phone_clean = preg_replace('/[\s\-\+]/', '', $phone);
if (!preg_match('/^\d{7,15}$/', $phone_clean)) {
    echo json_encode([
        'success' => false,
        'message' => 'Phone number must contain only digits (7 to 15 digits).'
    ]);
    exit;
}


// Validate Car License Number
// Letters, numbers, hyphens — min 4 characters
if (!preg_match('/^[a-zA-Z0-9\-]{4,}$/', $car_license)) {
    echo json_encode([
        'success' => false,
        'message' => 'Car License Number must be at least 4 characters (letters, numbers, hyphens only).'
    ]);
    exit;
}


// Validate Car Engine Number
// Digits only
if (!preg_match('/^\d+$/', $car_engine)) {
    echo json_encode([
        'success' => false,
        'message' => 'Car Engine Number must contain numbers only.'
    ]);
    exit;
}


// Validate date format and not in past

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid date format.'
    ]);
    exit;
}

if ($date < date('Y-m-d')) {
    echo json_encode([
        'success' => false,
        'message' => 'Appointment date cannot be in the past.'
    ]);
    exit;
}

// Check mechanic exists
$stmt = $pdo->prepare("SELECT mechanic_id FROM mechanics WHERE mechanic_id = :id");
$stmt->execute([':id' => $mechanic_id]);
if (!$stmt->fetch()) {
    echo json_encode([
        'success' => false,
        'message' => 'Selected mechanic does not exist.'
    ]);
    exit;
}


//  Check if this phone already has an
// appointment on this date (duplicate check)
$stmt = $pdo->prepare("
    SELECT appointment_id 
    FROM appointments 
    WHERE phone = :phone 
    AND appointment_date = :date
");
$stmt->execute([':phone' => $phone, ':date' => $date]);

if ($stmt->fetch()) {
    echo json_encode([
        'success' => false,
        'message' => 'You already have an appointment on this date. 
                      Please choose a different date.'
    ]);
    exit;
}


//Check if mechanic is fully booked
// (max 4 appointments per day)
$stmt = $pdo->prepare("
    SELECT COUNT(*) AS total 
    FROM appointments 
    WHERE mechanic_id = :mechanic_id 
    AND appointment_date = :date
");
$stmt->execute([':mechanic_id' => $mechanic_id, ':date' => $date]);
$row = $stmt->fetch();

if ((int)$row['total'] >= 4) {
    echo json_encode([
        'success' => false,
        'message' => 'This mechanic is fully booked on the selected date. 
                      Please choose another mechanic or date.'
    ]);
    exit;
}


// All checks passed — Save appointment

$stmt = $pdo->prepare("
    INSERT INTO appointments 
        (client_name, address, phone, car_license, car_engine, appointment_date, mechanic_id)
    VALUES 
        (:client_name, :address, :phone, :car_license, :car_engine, :date, :mechanic_id)
");

$stmt->execute([
    ':client_name' => $client_name,
    ':address'     => $address,
    ':phone'       => $phone,
    ':car_license' => $car_license,
    ':car_engine'  => $car_engine,
    ':date'        => $date,
    ':mechanic_id' => $mechanic_id
]);

$newId = $pdo->lastInsertId();

echo json_encode([
    'success'        => true,
    'message'        => 'Appointment booked successfully!',
    'appointment_id' => $newId
]);
exit;
?>
```

---
