<?php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AutoCare Workshop — Book Appointment</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@400;600;700;800&family=Barlow:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>


    <!--  HEADER  -->
    <header class="site-header">
        <div class="header-inner">
            <div class="logo">
                <span class="logo-icon">⚙</span>
                <div class="logo-text">
                    <span class="logo-main">AutoCare</span>
                    <span class="logo-sub">Workshop & Service Center</span>
                </div>
            </div>
            <nav class="header-nav">
                <span class="nav-badge">Book Your Appointment Online</span>
            </nav>
        </div>
    </header>

   
    <!--  HERO SECTION -->
  
    <section class="hero">
        <div class="hero-bg"></div>
        <div class="hero-content">
            <div class="hero-tag">Online Appointment System</div>
            <h1 class="hero-title">Book Your <span class="accent">Mechanic</span><br>Your Way.</h1>
            <p class="hero-desc">Choose your preferred mechanic, pick a date, and secure your slot — all without visiting the workshop.</p>
            <div class="hero-stats">
                <div class="stat"><span class="stat-num">5</span><span class="stat-label">Senior Mechanics</span></div>
                <div class="stat-divider"></div>
                <div class="stat"><span class="stat-num">4</span><span class="stat-label">Slots Per Day</span></div>
                <div class="stat-divider"></div>
                <div class="stat"><span class="stat-num">100%</span><span class="stat-label">Online Booking</span></div>
            </div>
        </div>
    </section>

  
    <!--  BOOKING FORM       -->
   
    <section class="booking-section">
        <div class="container">

            <div class="section-label">Appointment Form</div>
            <h2 class="section-title">Fill In Your Details</h2>

            <!-- Notification Box (hidden by default) -->
            <div id="notification" class="notification hidden"></div>

            <div class="form-card">
                <div class="form-card-header">
                    <div class="step-indicators">
                        <div class="step-dot active"></div>
                        <div class="step-line"></div>
                        <div class="step-dot" id="step2dot"></div>
                        <div class="step-line"></div>
                        <div class="step-dot" id="step3dot"></div>
                    </div>
                    <span class="form-card-title">New Appointment Request</span>
                </div>

                <form id="appointmentForm" novalidate>

                    <!--Name + Phone -->
                    <div class="form-row">
                        <div class="form-group">
                            <label for="client_name">Full Name <span class="required">*</span></label>
                            <div class="input-wrap">
                                <span class="input-icon">👤</span>
                                <input type="text" id="client_name" name="client_name"
                                       placeholder="e.g. John Smith" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="phone">Phone Number <span class="required">*</span></label>
                            <div class="input-wrap">
                                <span class="input-icon">📞</span>
                                <input type="tel" id="phone" name="phone"
                                       placeholder="e.g. 01712345678" required>
                            </div>
                        </div>
                    </div>

                    <!-- Address -->
                    <div class="form-row">
                        <div class="form-group full-width">
                            <label for="address">Address <span class="required">*</span></label>
                            <div class="input-wrap">
                                <span class="input-icon">🏠</span>
                                <input type="text" id="address" name="address"
                                       placeholder="e.g. House 12, Road 4, Dhanmondi, Dhaka" required>
                            </div>
                        </div>
                    </div>

                    <!--  Car License + Engine -->
                    <div class="form-row">
                        <div class="form-group">
                            <label for="car_license">Car License Number <span class="required">*</span></label>
                            <div class="input-wrap">
                                <span class="input-icon">🚗</span>
                                <input type="text" id="car_license" name="car_license"
                                       placeholder="e.g. DHA-1234" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="car_engine">Car Engine Number <span class="required">*</span></label>
                            <div class="input-wrap">
                                <span class="input-icon">🔧</span>
                                <input type="text" id="car_engine" name="car_engine"
                                       placeholder="e.g. EN-98234-XZ" required>
                            </div>
                        </div>
                    </div>

                    <!-- DIVIDER -->
                    <div class="form-divider">
                        <span>Schedule & Mechanic</span>
                    </div>

                    <!-- Date -->
                    <div class="form-row">
                        <div class="form-group">
                            <label for="appointment_date">Appointment Date <span class="required">*</span></label>
                            <div class="input-wrap">
                                <span class="input-icon">📅</span>
                                <input type="date" id="appointment_date" name="appointment_date" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="mechanic_id">Select Mechanic <span class="required">*</span></label>
                            <div class="input-wrap">
                                <span class="input-icon">👷</span>
                                <select id="mechanic_id" name="mechanic_id" required disabled>
                                    <option value="">— Select a date first —</option>
                                </select>
                            </div>
                            <div id="mechanic-loading" class="field-hint hidden">
                                <span class="spinner-small"></span> Checking availability...
                            </div>
                        </div>
                    </div>

                    <!-- MECHANIC AVAILABILITY CARDS -->
                    <div id="mechanic-cards" class="mechanic-cards hidden"></div>

                    <!-- SUBMIT -->
                    <div class="form-actions">
                        <button type="submit" id="submitBtn" class="btn-submit">
                            <span class="btn-text">Confirm Appointment</span>
                            <span class="btn-spinner hidden"></span>
                        </button>
                    </div>

                </form>
            </div>

        </div><!-- /container -->
    </section>

   
    <!--  SUCCESS MODAL  -->
   
    <div id="successModal" class="modal-overlay hidden">
        <div class="modal-box">
            <div class="modal-icon">✅</div>
            <h3 class="modal-title">Appointment Confirmed!</h3>
            <p class="modal-msg" id="modalMessage"></p>
            <button class="btn-modal-close" onclick="closeModal()">Book Another Appointment</button>
        </div>
    </div>

 
    <!--  FOOTER    -->
  
    <footer class="site-footer">
        <div class="footer-inner">
            <span>© 2025 AutoCare Workshop</span>
            <span class="footer-divider">|</span>
            <a href="admin/index.php" class="admin-link">Admin Panel →</a>
        </div>
    </footer>

    <script src="assets/js/main.js"></script>
</body>
</html>