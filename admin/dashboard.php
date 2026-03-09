<?php
session_start();

// Redirect to login if not authenticated
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: index.php');
    exit;
}

// LOGOUT HANDLER ─
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit;
}


require_once '../config/db.php';

// FETCH ALL APPOINTMENTS
$stmt = $pdo->query("
    SELECT
        a.appointment_id,
        a.client_name,
        a.phone,
        a.address,
        a.car_license,
        a.car_engine,
        a.appointment_date,
        a.created_at,
        m.mechanic_id,
        m.name        AS mechanic_name,
        m.specialization
    FROM appointments a
    JOIN mechanics m ON a.mechanic_id = m.mechanic_id
    ORDER BY a.appointment_date DESC, a.created_at DESC
");
$appointments = $stmt->fetchAll();

//FETCH ALL MECHANICS (for edit dropdown)
$mechanics = $pdo->query("SELECT * FROM mechanics ORDER BY mechanic_id")->fetchAll();

//STATS
$totalAppts   = count($appointments);
$todayDate    = date('Y-m-d');
$todayAppts   = count(array_filter($appointments, fn($a) => $a['appointment_date'] === $todayDate));
$upcomingAppts = count(array_filter($appointments, fn($a) => $a['appointment_date'] >= $todayDate));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — AutoCare Workshop</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@400;600;700;800&family=Barlow:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --red:       #E8210A;
            --red-dark:  #B91C0C;
            --red-glow:  rgba(232,33,10,0.18);
            --dark:      #0F0F0F;
            --dark2:     #1A1A1A;
            --dark3:     #242424;
            --dark4:     #2E2E2E;
            --steel:     #3A3A3A;
            --mid:       #6B6B6B;
            --light:     #A8A8A8;
            --off-white: #F0EFEB;
            --white:     #FFFFFF;
            --success:   #22C55E;
            --warning:   #F59E0B;
        }

        body {
            font-family: 'Barlow', sans-serif;
            background: var(--dark);
            color: var(--off-white);
            min-height: 100vh;
        }

        /* ── SIDEBAR ── */
        .layout { display: flex; min-height: 100vh; }

        .sidebar {
            width: 220px;
            background: var(--dark2);
            border-right: 1px solid var(--dark4);
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0; left: 0; bottom: 0;
            z-index: 50;
        }

        .sidebar-logo {
            padding: 24px 20px;
            border-bottom: 1px solid var(--dark4);
        }

        .sidebar-logo .icon {
            font-size: 28px;
            display: inline-block;
            animation: spin 8s linear infinite;
        }

        @keyframes spin { to { transform: rotate(360deg); } }

        .sidebar-logo .brand {
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 20px;
            font-weight: 800;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: var(--white);
            display: block;
            margin-top: 6px;
        }

        .sidebar-logo .sub {
            font-size: 10px;
            color: var(--mid);
            letter-spacing: 1.5px;
            text-transform: uppercase;
        }

        .sidebar-nav {
            flex: 1;
            padding: 20px 12px;
        }

        .nav-label {
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: var(--mid);
            padding: 0 8px;
            margin-bottom: 8px;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            color: var(--light);
            text-decoration: none;
            transition: all 0.2s;
            margin-bottom: 2px;
        }

        .nav-item:hover, .nav-item.active {
            background: var(--dark3);
            color: var(--white);
        }

        .nav-item.active { border-left: 3px solid var(--red); }

        .nav-item .nav-icon { font-size: 16px; }

        .sidebar-footer {
            padding: 16px 12px;
            border-top: 1px solid var(--dark4);
        }

        .admin-badge {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            background: var(--dark3);
            border-radius: 8px;
            margin-bottom: 8px;
        }

        .admin-avatar {
            width: 32px; height: 32px;
            background: var(--red);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 14px; font-weight: 700;
            color: var(--white);
            font-family: 'Barlow Condensed', sans-serif;
        }

        .admin-info .name {
            font-size: 13px; font-weight: 600;
            color: var(--white);
        }

        .admin-info .role {
            font-size: 10px; color: var(--mid);
            text-transform: uppercase; letter-spacing: 1px;
        }

        .btn-logout {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            background: transparent;
            border: 1px solid var(--dark4);
            border-radius: 8px;
            color: var(--mid);
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 13px;
            font-weight: 600;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            padding: 9px;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s;
        }

        .btn-logout:hover {
            border-color: var(--red);
            color: var(--red);
        }

        /* MAIN CONTENT  */
        .main {
            margin-left: 220px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        /* Top Bar */
        .topbar {
            background: var(--dark2);
            border-bottom: 1px solid var(--dark4);
            padding: 0 32px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 40;
        }

        .topbar-title {
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 20px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--white);
        }

        .topbar-date {
            font-size: 13px;
            color: var(--mid);
        }

        /* Content */
        .content { padding: 32px; }

        /* STATS CARDS*/
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-bottom: 32px;
        }

        .stat-card {
            background: var(--dark2);
            border: 1px solid var(--dark4);
            border-radius: 12px;
            padding: 20px 24px;
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .stat-icon {
            width: 48px; height: 48px;
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 22px;
            flex-shrink: 0;
        }

        .stat-icon.red     { background: rgba(232,33,10,0.15); }
        .stat-icon.green   { background: rgba(34,197,94,0.12); }
        .stat-icon.yellow  { background: rgba(245,158,11,0.12); }

        .stat-info .num {
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 36px;
            font-weight: 800;
            line-height: 1;
            color: var(--white);
        }

        .stat-info .lbl {
            font-size: 12px;
            color: var(--mid);
            letter-spacing: 0.5px;
            margin-top: 2px;
        }

        /* ── TABLE SECTION ── */
        .table-section {
            background: var(--dark2);
            border: 1px solid var(--dark4);
            border-radius: 12px;
            overflow: hidden;
        }

        .table-header {
            padding: 18px 24px;
            border-bottom: 1px solid var(--dark4);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }

        .table-title {
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 18px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--white);
        }

        /* Search */
        .search-wrap {
            position: relative;
        }

        .search-wrap input {
            background: var(--dark3);
            border: 1px solid var(--dark4);
            border-radius: 8px;
            color: var(--off-white);
            font-family: 'Barlow', sans-serif;
            font-size: 14px;
            padding: 8px 14px 8px 36px;
            outline: none;
            transition: all 0.2s;
            width: 220px;
        }

        .search-wrap input:focus {
            border-color: var(--red);
            box-shadow: 0 0 0 2px var(--red-glow);
        }

        .search-wrap::before {
            content: '🔍';
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 13px;
            pointer-events: none;
        }

        .search-wrap input::placeholder { color: var(--steel); }

        /* Table */
        .table-wrap { overflow-x: auto; }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead tr {
            background: var(--dark3);
            border-bottom: 2px solid var(--dark4);
        }

        th {
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: var(--mid);
            padding: 12px 16px;
            text-align: left;
            white-space: nowrap;
        }

        tbody tr {
            border-bottom: 1px solid var(--dark4);
            transition: background 0.15s;
        }

        tbody tr:last-child { border-bottom: none; }

        tbody tr:hover { background: var(--dark3); }

        td {
            padding: 14px 16px;
            font-size: 14px;
            color: var(--off-white);
            vertical-align: middle;
        }

        .td-name { font-weight: 600; color: var(--white); }

        .td-phone { color: var(--light); font-size: 13px; }

        .td-license {
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 14px;
            font-weight: 700;
            letter-spacing: 1px;
            color: var(--warning);
        }

        .td-date {
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 15px;
            font-weight: 600;
        }

        .date-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .date-badge.today {
            background: rgba(34,197,94,0.15);
            color: #86efac;
            border: 1px solid rgba(34,197,94,0.3);
        }

        .date-badge.upcoming {
            background: rgba(245,158,11,0.1);
            color: #fcd34d;
            border: 1px solid rgba(245,158,11,0.25);
        }

        .date-badge.past {
            background: var(--dark3);
            color: var(--mid);
            border: 1px solid var(--dark4);
        }

        .mech-tag {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: var(--dark3);
            border: 1px solid var(--dark4);
            border-radius: 20px;
            padding: 4px 10px;
            font-size: 12px;
            font-weight: 500;
            color: var(--light);
        }

        /* Edit button */
        .btn-edit {
            background: var(--dark3);
            border: 1px solid var(--dark4);
            border-radius: 6px;
            color: var(--light);
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 1px;
            text-transform: uppercase;
            padding: 7px 14px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-edit:hover {
            background: var(--red);
            border-color: var(--red);
            color: var(--white);
        }

        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 60px 24px;
            color: var(--mid);
        }

        .empty-state .empty-icon { font-size: 48px; margin-bottom: 12px; }
        .empty-state p { font-size: 15px; }

        /* EDIT MODAL */
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.75);
            backdrop-filter: blur(4px);
            z-index: 200;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        .modal-overlay.hidden { display: none; }

        .modal-box {
            background: var(--dark2);
            border: 1px solid var(--dark4);
            border-radius: 16px;
            width: 100%;
            max-width: 520px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0,0,0,0.6);
            animation: popIn 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        @keyframes popIn {
            from { opacity: 0; transform: scale(0.9); }
            to   { opacity: 1; transform: scale(1); }
        }

        .modal-header {
            background: var(--red);
            padding: 16px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .modal-header h3 {
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 18px;
            font-weight: 700;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: var(--white);
        }

        .modal-close {
            background: rgba(255,255,255,0.15);
            border: none;
            color: var(--white);
            font-size: 18px;
            width: 30px; height: 30px;
            border-radius: 50%;
            cursor: pointer;
            display: flex; align-items: center; justify-content: center;
            transition: background 0.2s;
        }

        .modal-close:hover { background: rgba(255,255,255,0.25); }

        .modal-body { padding: 28px 24px; }

        /* Client info in modal */
        .client-info-strip {
            background: var(--dark3);
            border: 1px solid var(--dark4);
            border-radius: 8px;
            padding: 14px 16px;
            margin-bottom: 20px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }

        .info-item .lbl {
            font-size: 10px;
            color: var(--mid);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .info-item .val {
            font-size: 14px;
            font-weight: 600;
            color: var(--white);
            margin-top: 2px;
        }

        /* Modal form */
        .modal-form-group {
            margin-bottom: 16px;
        }

        .modal-label {
            display: block;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: var(--light);
            margin-bottom: 8px;
        }

        .modal-input-wrap { position: relative; }

        .modal-icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 15px;
            pointer-events: none;
        }

        .modal-input, .modal-select {
            width: 100%;
            background: var(--dark3);
            border: 1px solid var(--dark4);
            border-radius: 8px;
            color: var(--off-white);
            font-family: 'Barlow', sans-serif;
            font-size: 15px;
            padding: 11px 14px 11px 40px;
            outline: none;
            transition: all 0.2s;
            -webkit-appearance: none;
            appearance: none;
        }

        .modal-select {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%236B6B6B' stroke-width='2' fill='none' stroke-linecap='round'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 14px center;
            background-color: var(--dark3);
            padding-right: 36px;
            cursor: pointer;
        }

        .modal-input:focus, .modal-select:focus {
            border-color: var(--red);
            box-shadow: 0 0 0 3px var(--red-glow);
            background: var(--dark);
        }

        .modal-select option {
            background: var(--dark3);
            color: var(--off-white);
        }

        /* Availability indicator in modal */
        #modal-availability {
            margin-top: 8px;
            font-size: 13px;
            color: var(--mid);
            min-height: 18px;
        }

        /* Modal notification */
        #modal-notification {
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 14px;
            border-left: 3px solid;
        }

        #modal-notification.success {
            background: rgba(34,197,94,0.1);
            border-color: var(--success);
            color: #86efac;
        }

        #modal-notification.error {
            background: rgba(232,33,10,0.1);
            border-color: var(--red);
            color: #fca5a5;
        }

        #modal-notification.hidden { display: none; }

        /* Modal footer */
        .modal-footer {
            padding: 16px 24px;
            border-top: 1px solid var(--dark4);
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }

        .btn-cancel {
            background: transparent;
            border: 1px solid var(--dark4);
            border-radius: 8px;
            color: var(--mid);
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 14px;
            font-weight: 600;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            padding: 10px 20px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-cancel:hover {
            border-color: var(--steel);
            color: var(--light);
        }

        .btn-save {
            background: var(--red);
            border: none;
            border-radius: 8px;
            color: var(--white);
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 14px;
            font-weight: 700;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            padding: 10px 24px;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-save:hover {
            background: var(--red-dark);
            transform: translateY(-1px);
            box-shadow: 0 4px 14px var(--red-glow);
        }

        .btn-save:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .spinner-sm {
            width: 14px; height: 14px;
            border: 2px solid rgba(255,255,255,0.3);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 0.7s linear infinite;
            display: none;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar { display: none; }
            .main { margin-left: 0; }
            .stats-grid { grid-template-columns: 1fr; }
            .content { padding: 16px; }
        }
    </style>
</head>
<body>

<div class="layout">

   
    <!--  SIDEBAR -->

    <aside class="sidebar">
        <div class="sidebar-logo">
            <span class="icon">⚙</span>
            <span class="brand">AutoCare</span>
            <span class="sub">Admin Panel</span>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-label">Menu</div>
            <a href="dashboard.php" class="nav-item active">
                <span class="nav-icon">📋</span> Appointments
            </a>
            <a href="../index.php" class="nav-item" target="_blank">
                <span class="nav-icon">🌐</span> Booking Page
            </a>
        </nav>

        <div class="sidebar-footer">
            <div class="admin-badge">
                <div class="admin-avatar">A</div>
                <div class="admin-info">
                    <div class="name"><?= htmlspecialchars($_SESSION['admin_user']) ?></div>
                    <div class="role">Administrator</div>
                </div>
            </div>
            <a href="?logout=1" class="btn-logout">⬡ Logout</a>
        </div>
    </aside>

   
    <!--  MAIN CONTENT -->
   
    <main class="main">

        <!-- Top Bar -->
        <div class="topbar">
            <span class="topbar-title">Appointment Dashboard</span>
            <span class="topbar-date"><?= date('l, F j, Y') ?></span>
        </div>

        <div class="content">

            <!-- STATS  -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <div class="num"><?= $totalAppts ?></div>
                        <div class="lbl">Total Appointments</div>
                    </div>
                </div>
                <div class="stat-card">
                    
                    <div class="stat-info">
                        <div class="num"><?= $todayAppts ?></div>
                        <div class="lbl">Today's Appointments</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon yellow">📅</div>
                    <div class="stat-info">
                        <div class="num"><?= $upcomingAppts ?></div>
                        <div class="lbl">Upcoming (incl. today)</div>
                    </div>
                </div>
            </div>

            <!-- APPOINTMENTS TABLE  -->
            <div class="table-section">
                <div class="table-header">
                    <span class="table-title">All Appointments</span>
                    <div class="search-wrap">
                        <input type="text" id="searchInput"
                               placeholder="Search by name, phone, car..." />
                    </div>
                </div>

                <div class="table-wrap">
                    <?php if (empty($appointments)): ?>
                        <div class="empty-state">
                            <div class="empty-icon">🗓</div>
                            <p>No appointments yet. They will appear here once clients book.</p>
                        </div>
                    <?php else: ?>
                    <table id="appointmentsTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Client Name</th>
                                <th>Phone</th>
                                <th>Car Reg. No.</th>
                                <th>Appt. Date</th>
                                <th>Mechanic</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($appointments as $i => $appt):
                            $apptDate  = $appt['appointment_date'];
                            $isToday   = $apptDate === $todayDate;
                            $isPast    = $apptDate < $todayDate;
                            $badgeClass = $isToday ? 'today' : ($isPast ? 'past' : 'upcoming');
                            $badgeLabel = $isToday ? 'Today' : '';
                        ?>
                        <tr data-search="<?= strtolower(htmlspecialchars(
                            $appt['client_name'] . ' ' .
                            $appt['phone'] . ' ' .
                            $appt['car_license'] . ' ' .
                            $appt['mechanic_name']
                        )) ?>">
                            <td style="color:var(--mid); font-size:13px;"><?= $i + 1 ?></td>
                            <td class="td-name"><?= htmlspecialchars($appt['client_name']) ?></td>
                            <td class="td-phone"><?= htmlspecialchars($appt['phone']) ?></td>
                            <td class="td-license"><?= htmlspecialchars($appt['car_license']) ?></td>
                            <td>
                                <span class="date-badge <?= $badgeClass ?>">
                                    <?= date('d M Y', strtotime($apptDate)) ?>
                                    <?= $badgeLabel ? " — $badgeLabel" : '' ?>
                                </span>
                            </td>
                            <td>
                                <span class="mech-tag">
                                    👷 <?= htmlspecialchars($appt['mechanic_name']) ?>
                                </span>
                            </td>
                            <td>
                                <button class="btn-edit" onclick="openEditModal(
                                    <?= $appt['appointment_id'] ?>,
                                    '<?= htmlspecialchars($appt['client_name']) ?>',
                                    '<?= htmlspecialchars($appt['phone']) ?>',
                                    '<?= htmlspecialchars($appt['car_license']) ?>',
                                    '<?= $apptDate ?>',
                                    <?= $appt['mechanic_id'] ?>
                                )">✏ Edit</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>
            </div><!-- /table-section -->

        </div><!-- /content -->
    </main>
</div>


<!--  EDIT MODAL  -->

<div id="editModal" class="modal-overlay hidden">
    <div class="modal-box">

        <div class="modal-header">
            <h3>✏ Edit Appointment</h3>
            <button class="modal-close" onclick="closeEditModal()">✕</button>
        </div>

        <div class="modal-body">

            <!-- Client info strip (read-only) -->
            <div class="client-info-strip">
                <div class="info-item">
                    <div class="lbl">Client Name</div>
                    <div class="val" id="modal-client-name">—</div>
                </div>
                <div class="info-item">
                    <div class="lbl">Phone</div>
                    <div class="val" id="modal-client-phone">—</div>
                </div>
                <div class="info-item">
                    <div class="lbl">Car License</div>
                    <div class="val" id="modal-client-license">—</div>
                </div>
                <div class="info-item">
                    <div class="lbl">Appointment ID</div>
                    <div class="val" id="modal-appt-id-display">—</div>
                </div>
            </div>

            <!-- Modal notification -->
            <div id="modal-notification" class="hidden"></div>

            <!-- Edit Fields -->
            <div class="modal-form-group">
                <label class="modal-label">New Appointment Date</label>
                <div class="modal-input-wrap">
                    <span class="modal-icon">📅</span>
                    <input type="date" id="modal-date" class="modal-input" />
                </div>
            </div>

            <div class="modal-form-group">
                <label class="modal-label">Assign Mechanic</label>
                <div class="modal-input-wrap">
                    <span class="modal-icon">👷</span>
                    <select id="modal-mechanic" class="modal-select">
                        <?php foreach ($mechanics as $m): ?>
                        <option value="<?= $m['mechanic_id'] ?>">
                            <?= htmlspecialchars($m['name']) ?> — <?= htmlspecialchars($m['specialization']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div id="modal-availability"></div>
            </div>

        </div><!-- /modal-body -->

        <div class="modal-footer">
            <button class="btn-cancel" onclick="closeEditModal()">Cancel</button>
            <button class="btn-save" id="saveBtn" onclick="saveEdit()">
                <span id="save-text">Save Changes</span>
                <span class="spinner-sm" id="save-spinner"></span>
            </button>
        </div>

    </div>
</div>


<!--  JAVASCRIPT                               -->

<script>

// STATE 
let currentAppointmentId = null;
const today = new Date().toISOString().split('T')[0];

// SEARCH 
document.getElementById('searchInput').addEventListener('input', function () {
    const query = this.value.toLowerCase().trim();
    document.querySelectorAll('#appointmentsTable tbody tr').forEach(row => {
        const text = row.dataset.search || '';
        row.style.display = text.includes(query) ? '' : 'none';
    });
});

// OPEN EDIT MODAL
function openEditModal(id, name, phone, license, date, mechanicId) {
    currentAppointmentId = id;

    // Populate info strip
    document.getElementById('modal-client-name').textContent    = name;
    document.getElementById('modal-client-phone').textContent   = phone;
    document.getElementById('modal-client-license').textContent = license;
    document.getElementById('modal-appt-id-display').textContent = '#' + id;

    
    const dateInput = document.getElementById('modal-date');
    dateInput.value = date;
    dateInput.setAttribute('min', today);

    
    document.getElementById('modal-mechanic').value = mechanicId;

    // Clear notifications
    hideModalNotification();
    document.getElementById('modal-availability').textContent = '';

    // Show modal
    document.getElementById('editModal').classList.remove('hidden');

    // Fetch availability for current date
    fetchModalAvailability(date, mechanicId);
}

// CLOSE MODAL 
function closeEditModal() {
    document.getElementById('editModal').classList.add('hidden');
    currentAppointmentId = null;
}

// Close on backdrop click
document.getElementById('editModal').addEventListener('click', function (e) {
    if (e.target === this) closeEditModal();
});

// ── AVAILABILITY CHECK ON DATE CHANGE ────
document.getElementById('modal-date').addEventListener('change', function () {
    const date     = this.value;
    const mechId   = document.getElementById('modal-mechanic').value;
    fetchModalAvailability(date, mechId);
});

document.getElementById('modal-mechanic').addEventListener('change', function () {
    const date   = document.getElementById('modal-date').value;
    const mechId = this.value;
    if (date) fetchModalAvailability(date, mechId);
});

function fetchModalAvailability(date, selectedMechId) {
    if (!date) return;
    const avail = document.getElementById('modal-availability');
    avail.textContent = 'Checking availability...';
    avail.style.color = 'var(--mid)';

    fetch(`../api/get_mechanics.php?date=${date}`)
        .then(r => r.json())
        .then(data => {
            if (!data.success) {
                avail.textContent = 'Could not fetch availability.';
                return;
            }
            const mech = data.mechanics.find(m => m.mechanic_id == selectedMechId);
            if (mech) {
                const slots = parseInt(mech.free_slots);
                // Exclude current appointment from count
                const effectiveSlots = slots < 4 ? slots + 1 : slots; // adding 1 because current appt counts
                if (slots === 0) {
                    // check if current appt is theirs
                    avail.textContent = '⚠ This mechanic is fully booked on this date (excluding this appointment it may be okay — server will verify).';
                    avail.style.color = 'var(--warning)';
                } else {
                    avail.textContent = `✓ ${slots} slot(s) available on this date.`;
                    avail.style.color = 'var(--success)';
                }
            }
        })
        .catch(() => { avail.textContent = ''; });
}

// SAVE EDIT 
function saveEdit() {
    const date    = document.getElementById('modal-date').value;
    const mechId  = document.getElementById('modal-mechanic').value;

    if (!date || !mechId) {
        showModalNotification('Please select both a date and a mechanic.', 'error');
        return;
    }

    // Loading state
    const saveBtn    = document.getElementById('saveBtn');
    const saveText   = document.getElementById('save-text');
    const saveSpinner = document.getElementById('save-spinner');
    saveBtn.disabled       = true;
    saveText.textContent   = 'Saving...';
    saveSpinner.style.display = 'inline-block';
    hideModalNotification();

    const formData = new FormData();
    formData.append('appointment_id',   currentAppointmentId);
    formData.append('appointment_date', date);
    formData.append('mechanic_id',      mechId);

    fetch('../api/update_appointment.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        saveBtn.disabled        = false;
        saveText.textContent    = 'Save Changes';
        saveSpinner.style.display = 'none';

        if (data.success) {
            showModalNotification('✅ ' + data.message, 'success');
            // Reload page after short delay to refresh table
            setTimeout(() => { location.reload(); }, 1200);
        } else {
            showModalNotification('⚠ ' + data.message, 'error');
        }
    })
    .catch(() => {
        saveBtn.disabled = false;
        saveText.textContent = 'Save Changes';
        saveSpinner.style.display = 'none';
        showModalNotification('Something went wrong. Please try again.', 'error');
    });
}

// ── MODAL NOTIFICATIONS 
function showModalNotification(msg, type) {
    const n = document.getElementById('modal-notification');
    n.textContent = msg;
    n.className   = type;
}

function hideModalNotification() {
    const n = document.getElementById('modal-notification');
    n.className = 'hidden';
    n.textContent = '';
}

</script>
</body>
</html>