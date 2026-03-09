//DOM REFERENCES 
const dateInput       = document.getElementById('appointment_date');
const mechanicSelect  = document.getElementById('mechanic_id');
const mechanicCards   = document.getElementById('mechanic-cards');
const mechanicLoading = document.getElementById('mechanic-loading');
const form            = document.getElementById('appointmentForm');
const submitBtn       = document.getElementById('submitBtn');
const btnText         = submitBtn.querySelector('.btn-text');
const btnSpinner      = submitBtn.querySelector('.btn-spinner');
const notification    = document.getElementById('notification');
const step2dot        = document.getElementById('step2dot');
const step3dot        = document.getElementById('step3dot');


const today = new Date().toISOString().split('T')[0];
dateInput.setAttribute('min', today);

// WHEN DATE CHANGES, FETCH MECHANIC AVAILABILITY

dateInput.addEventListener('change', function () {
    const selectedDate = this.value;

    if (!selectedDate) {
        resetMechanicField();
        return;
    }

    // Show loading state
    mechanicSelect.disabled = true;
    mechanicSelect.innerHTML = '<option value="">Loading mechanics...</option>';
    mechanicLoading.classList.remove('hidden');
    mechanicCards.classList.add('hidden');
    mechanicCards.innerHTML = '';
    step2dot.classList.add('active');

    // AJAX call to get_mechanics.php
    fetch(`api/get_mechanics.php?date=${selectedDate}`)
        .then(response => response.json())
        .then(data => {
            mechanicLoading.classList.add('hidden');

            if (!data.success) {
                showNotification(data.message, 'error');
                resetMechanicField();
                return;
            }

            populateMechanicDropdown(data.mechanics);

            renderMechanicCards(data.mechanics);

            mechanicSelect.disabled = false;
            step3dot.classList.add('active');
        })
        .catch(err => {
            mechanicLoading.classList.add('hidden');
            showNotification('Could not fetch mechanic availability. Please try again.', 'error');
            resetMechanicField();
            console.error('Fetch error:', err);
        });
});

// POPULATE THE MECHANIC DROPDOWN

function populateMechanicDropdown(mechanics) {
    mechanicSelect.innerHTML = '<option value="">— Choose your mechanic —</option>';

    mechanics.forEach(m => {
        const option = document.createElement('option');
        option.value = m.mechanic_id;

        const slots = parseInt(m.free_slots);
        const slotText = slots === 0
            ? '✗ Fully Booked'
            : `✓ ${slots} slot${slots > 1 ? 's' : ''} free`;

        option.textContent = `${m.name} (${m.specialization}) — ${slotText}`;

        if (slots === 0) {
            option.disabled = true;
            option.style.color = '#6B6B6B';
        }

        mechanicSelect.appendChild(option);
    });
}

// RENDER MECHANIC AVAILABILITY CARDS
function renderMechanicCards(mechanics) {
    mechanicCards.innerHTML = '';

    mechanics.forEach(m => {
        const slots  = parseInt(m.free_slots);
        const booked = parseInt(m.booked_slots);

        // Color for slot count
        let slotClass = 'green';
        if (slots <= 1) slotClass = 'red';
        else if (slots <= 2) slotClass = 'yellow';

        // Build slot pips (visual dots)
        let pips = '';
        for (let i = 0; i < 4; i++) {
            const filled = i < booked;
            pips += `<span class="pip ${filled ? 'pip-filled' : 'pip-empty'}"></span>`;
        }

        const card = document.createElement('div');
        card.className = `mech-card ${slots === 0 ? 'full' : 'available'}`;
        card.dataset.id = m.mechanic_id;

        card.innerHTML = `
            <div class="mech-name">${m.name.split(' ')[0]}</div>
            <div class="mech-spec">${m.specialization}</div>
            <div class="mech-slots ${slotClass}">${slots}</div>
            <div class="mech-slots-label">slot${slots !== 1 ? 's' : ''} free</div>
            <div class="pip-row">${pips}</div>
        `;

        mechanicCards.appendChild(card);
    });

    // Add pip styles inline (once)
    if (!document.getElementById('pip-styles')) {
        const style = document.createElement('style');
        style.id = 'pip-styles';
        style.textContent = `
            .pip-row { display: flex; justify-content: center; gap: 4px; margin-top: 8px; }
            .pip { width: 8px; height: 8px; border-radius: 50%; }
            .pip-filled { background: #E8210A; }
            .pip-empty  { background: #2E2E2E; border: 1px solid #3A3A3A; }
        `;
        document.head.appendChild(style);
    }

    mechanicCards.classList.remove('hidden');

    // Clicking a card also selects in dropdown
    mechanicCards.querySelectorAll('.mech-card.available').forEach(card => {
        card.addEventListener('click', function () {
            const id = this.dataset.id;
            mechanicSelect.value = id;
            // Highlight selected card
            mechanicCards.querySelectorAll('.mech-card').forEach(c => c.classList.remove('selected'));
            this.classList.add('selected');
        });
    });
}

// Sync card highlight when dropdown changes
mechanicSelect.addEventListener('change', function () {
    const id = this.value;
    mechanicCards.querySelectorAll('.mech-card').forEach(c => {
        c.classList.toggle('selected', c.dataset.id === id);
    });
});

// FORM SUBMISSION -AJAX to book_appointment.php
form.addEventListener('submit', function (e) {
    e.preventDefault();
    hideNotification();

//  COLLECT VALUES
const name    = document.getElementById('client_name').value.trim();
const phone   = document.getElementById('phone').value.trim();
const address = document.getElementById('address').value.trim();
const license = document.getElementById('car_license').value.trim();
const engine  = document.getElementById('car_engine').value.trim();
const date    = dateInput.value;
const mechId  = mechanicSelect.value;

if (!name) {
    showNotification('Full Name is required.', 'error');
    document.getElementById('client_name').focus();
    return;
}

if (!phone) {
    showNotification('Phone Number is required.', 'error');
    document.getElementById('phone').focus();
    return;
}

if (!address) {
    showNotification('Address is required.', 'error');
    document.getElementById('address').focus();
    return;
}

if (!license) {
    showNotification('Car License Number is required.', 'error');
    document.getElementById('car_license').focus();
    return;
}

if (!engine) {
    showNotification('Car Engine Number is required.', 'error');
    document.getElementById('car_engine').focus();
    return;
}

if (!date) {
    showNotification('Please select an Appointment Date.', 'error');
    document.getElementById('appointment_date').focus();
    return;
}

if (!mechId) {
    showNotification('Please select a Mechanic.', 'error');
    return;
}

// Only letters and spaces, minimum 3 characters
if (!/^[a-zA-Z\s]{3,}$/.test(name)) {
    showNotification('Name must be at least 3 characters and contain only letters.', 'error');
    document.getElementById('client_name').focus();
    return;
}

// Strip spaces, dashes, plus sign then check digits only, 7-15 digits
const phoneClean = phone.replace(/[\s\-\+]/g, '');
if (!/^\d{7,15}$/.test(phoneClean)) {
    showNotification('Phone number must contain only digits (7 to 15 digits).', 'error');
    document.getElementById('phone').focus();
    return;
}

//  CAR LICENSE VALIDATION
// Letters, numbers, hyphens only — min 4 characters
if (!/^[a-zA-Z0-9\-]{4,}$/.test(license)) {
    showNotification('Car License Number must be at least 4 characters (letters, numbers, hyphens only).', 'error');
    document.getElementById('car_license').focus();
    return;
}

// CAR ENGINE NUMBER VALIDATION
// Digits only (as per your requirement)
if (!/^\d+$/.test(engine)) {
    showNotification('Car Engine Number must contain numbers only.', 'error');
    document.getElementById('car_engine').focus();
    return;
}

//  DATE VALIDATION 
const selectedDate = new Date(date + 'T00:00:00');
const todayDate    = new Date(today + 'T00:00:00');

if (selectedDate < todayDate) {
    showNotification('Appointment date cannot be in the past.', 'error');
    document.getElementById('appointment_date').focus();
    return;
}

    // Set loading state
    setSubmitLoading(true);

    // Build form data
    const formData = new FormData();
    formData.append('client_name',       name);
    formData.append('phone',             phone);
    formData.append('address',           address);
    formData.append('car_license',       license);
    formData.append('car_engine',        engine);
    formData.append('appointment_date',  date);
    formData.append('mechanic_id',       mechId);

    // AJAX POST to book_appointment.php
    fetch('api/book_appointment.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        setSubmitLoading(false);

        if (data.success) {
            // Get mechanic name for confirmation message
            const selectedOption = mechanicSelect.options[mechanicSelect.selectedIndex];
            const mechanicName   = selectedOption ? selectedOption.textContent.split(' (')[0] : '';

            showSuccessModal(
                `Your appointment has been booked for <strong>${formatDate(date)}</strong> ` +
                `with <strong>${mechanicName}</strong>.<br><br>` +
                `Appointment ID: <strong>#${data.appointment_id}</strong>`
            );

            form.reset();
            resetMechanicField();
            resetStepDots();

        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(err => {
        setSubmitLoading(false);
        showNotification('Something went wrong. Please try again.', 'error');
        console.error('Submit error:', err);
    });
});

// HELPER FUNCTIONS
function resetMechanicField() {
    mechanicSelect.innerHTML = '<option value="">— Select a date first —</option>';
    mechanicSelect.disabled = true;
    mechanicCards.classList.add('hidden');
    mechanicCards.innerHTML = '';
    mechanicLoading.classList.add('hidden');
}

function resetStepDots() {
    step2dot.classList.remove('active', 'done');
    step3dot.classList.remove('active', 'done');
}

function setSubmitLoading(loading) {
    submitBtn.disabled = loading;
    btnText.textContent = loading ? 'Processing...' : 'Confirm Appointment';
    btnSpinner.classList.toggle('hidden', !loading);
}

function showNotification(msg, type) {
    notification.textContent = msg;
    notification.className = `notification ${type}`;
    notification.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function hideNotification() {
    notification.className = 'notification hidden';
}

function showSuccessModal(html) {
    document.getElementById('modalMessage').innerHTML = html;
    document.getElementById('successModal').classList.remove('hidden');
}

function closeModal() {
    document.getElementById('successModal').classList.add('hidden');
}

function formatDate(dateStr) {
    const d = new Date(dateStr + 'T00:00:00');
    return d.toLocaleDateString('en-US', {
        weekday: 'long', year: 'numeric',
        month: 'long', day: 'numeric'
    });
}