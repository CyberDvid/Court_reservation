<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Booking Details</title>
<style>
body {
    font-family: Arial, sans-serif;
    background-image: url('1.png');
    background-size: cover;
    background-position: center;
    background-attachment: fixed;
    margin: 0;
    padding: 0;
}
.header {
    background-color: #007D14;
    padding: 15px;
    text-align: center;
    color: white;
    font-size: 24px;
    font-weight: bold;
}
.booking-form {
    width: 50%;
    margin: 40px auto;
    padding: 30px;
    background-color: rgba(255,255,255,0.95);
    border-radius: 12px;
    box-shadow: 0 0 25px rgba(0,0,0,0.2);
}
.form-group { display: flex; flex-direction: column; margin-bottom: 15px; }
label { font-weight: bold; margin-bottom: 5px; }
input, select { padding: 12px; border: 1px solid #ccc; border-radius: 8px; font-size: 16px; }
.two-columns { display: flex; gap: 15px; }
.two-columns .form-group { width: 48%; }
button {
    background-color: #007D14;
    color: white;
    border: none;
    padding: 12px 20px;
    border-radius: 8px;
    cursor: pointer;
    font-size: 16px;
    width: 100%;
}
button:hover { background-color: #005f0e; }

/* GCash Modal */
.modal {
    display: none;
    position: fixed;
    top:0; left:0;
    width:100%; height:100%;
    backdrop-filter: blur(5px);
    background: rgba(0,0,0,0.5);
    z-index: 999;
    justify-content: center;
    align-items: center;
}
.modal-content {
    border-radius: 20px;
    padding: 30px 25px;
    width: 350px;
    max-width: 90%;
    text-align: center;
    color: white;
    transform: scale(0);
    animation: popIn 0.4s forwards;
}
.modal-content h2 { margin-bottom: 10px; font-size: 22px; }
.modal-content p { font-size: 16px; margin: 10px 0; }
.qr-placeholder {
    width: 150px;
    height: 150px;
    background: white;
    margin: 20px auto;
    border-radius: 15px;
    display: flex;
    justify-content: center;
    align-items: center;
    color: #00a859;
    font-weight: bold;
    font-size: 14px;
}
.close-btn {
    background-color: white;
    color: #00a859;
    border: none;
    padding: 12px 30px;
    border-radius: 25px;
    cursor: pointer;
    font-size: 16px;
    width: 100%;
    transition: 0.3s;
    font-weight: bold;
}
.close-btn:hover { background-color: #e6e6e6; }

@keyframes popIn { 0% { transform: scale(0.5); opacity:0; } 100% { transform: scale(1); opacity:1; } }

.modal.gcash { background: #0a6cff; }
.modal-content.gcash-style {
    background: transparent;
    box-shadow: none;
    padding: 0;
    width: 420px;
    max-width: 92%;
    color: inherit;
}
.gcash-card {
    background: #ffffff;
    border-radius: 18px;
    padding: 22px 20px 16px;
    width: 100%;
    color: #0a0a0a;
    position: relative;
}
.gcash-card:before {
    content: "";
    position: absolute;
    top: -10px;
    left: 50%;
    transform: translateX(-50%);
    width: 0;
    height: 0;
    border-left: 12px solid transparent;
    border-right: 12px solid transparent;
    border-bottom: 12px solid #ffffff;
}
.gcash-logo {
    display: flex;
    justify-content: center;
    align-items: center;
    margin-bottom: 12px;
}
.gcash-logo img { height: 100px; }
.gcash-qr {
    display: flex;
    justify-content: center;
    margin: 12px 0 6px;
}
.gcash-qr img {
    width: 180px;
    height: 180px;
    background: #ffffff;
    border-radius: 12px;
}
.gcash-fee { text-align: center; color: #6b7280; font-size: 12px; margin: 8px 0 10px; }
.gcash-name { text-align: center; font-weight: 700; color: #0a0a0a; letter-spacing: 0.5px; }
.gcash-meta { margin-top: 8px; font-size: 14px; color: #374151; }
.gcash-row { display: flex; justify-content: center; gap: 6px; margin-top: 4px; }
.gcash-row .label { color: #6b7280; }
.gcash-row .value { color: #111827; font-weight: 600; }
.gcash-ok {
    margin-top: 14px;
    background: #0a6cff;
    color: #ffffff;
    border: none;
    padding: 12px 18px;
    border-radius: 9999px;
    width: 100%;
    font-weight: 700;
    cursor: pointer;
}
.gcash-ok:hover,
.gcash-ok:focus,
.gcash-ok:active {
    background: #0a6cff;
    color: #ffffff;
    outline: none;
}

/* Reference Input (Inline) */
.reference-input {
    display: none;
    margin-top: 15px;
}
.reference-input label {
    font-weight: bold;
    margin-bottom: 5px;
    display: block;
}
.reference-input input {
    width: 100%;
    padding: 10px;
    font-size: 16px;
    border: 1px solid #ccc;
    border-radius: 6px;
}

/* Validation Modal */
#validation-modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    z-index: 9999;
    justify-content: center;
    align-items: center;
}
#validation-modal .modal-content {
    background: #fff;
    padding: 25px;
    border-radius: 10px;
    text-align: center;
    width: 300px;
    box-shadow: 0 0 15px rgba(0,0,0,0.3);
}
#validation-modal .modal-content h3 {
    color: black;
    font-size: 20px;
    margin-bottom: 15px;
}
#validation-modal .modal-content p {
    font-size: 16px;
    color: #333;
    margin: 10px 0;
}
#validation-modal .modal-btns {
    display: flex;
    justify-content: center;
    gap: 15px;
    margin-top: 20px;
}
#validation-modal .modal-btns button {
    padding: 8px 20px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-weight: bold;
}
#validation-modal .confirm-btn {
    background-color: #e60000;
    color: white;
}
#validation-modal .cancel-btn {
    background-color: #007D14;
}

/* Duplicate Modal */
#duplicate-modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    z-index: 9999;
    justify-content: center;
    align-items: center;
}
#duplicate-modal .modal-content {
    background: #fff;
    padding: 25px;
    border-radius: 10px;
    text-align: center;
    width: 300px;
    box-shadow: 0 0 15px rgba(0,0,0,0.3);
}
#duplicate-modal .modal-content h3 {
    color: black;
    font-size: 20px;
    margin-bottom: 15px;
}
#duplicate-modal .modal-content p {
    font-size: 16px;
    color: #333;
    margin: 10px 0;
}
#duplicate-modal .modal-btns {
    display: flex;
    justify-content: center;
    gap: 15px;
    margin-top: 20px;
}
#duplicate-modal .modal-btns button {
    padding: 8px 20px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-weight: bold;
}
#duplicate-modal .confirm-btn {
    background-color: #e60000;
    color: white;
}
#duplicate-modal .cancel-btn {
    background-color: #007D14;
}

/* Booking Result Modal */
#booking-result-modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    z-index: 9999;
    justify-content: center;
    align-items: center;
}
#booking-result-modal .modal-content {
    background: #fff;
    padding: 25px;
    border-radius: 10px;
    text-align: center;
    width: 300px;
    box-shadow: 0 0 15px rgba(0,0,0,0.3);
}
#booking-result-modal .modal-content h3 {
    color: black;
    font-size: 20px;
    margin-bottom: 15px;
}
#booking-result-modal .modal-content p {
    font-size: 16px;
    color: #333;
    margin: 10px 0;
}
#booking-result-modal .modal-btns {
    display: flex;
    justify-content: center;
    gap: 15px;
    margin-top: 20px;
}
#booking-result-modal .modal-btns button {
    padding: 8px 20px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-weight: bold;
}
#booking-result-modal .confirm-btn {
    background-color: #007D14;
    color: white;
}
</style>
</head>
<body>

<div class="header">BOOKING DETAILS</div>

<div class="booking-form">
<form action="confirm_booking.php" method="post" onsubmit="return validatePeople();">
    <input type="hidden" name="court_id" value="<?php echo isset($_GET['court']) ? intval($_GET['court']) : 0; ?>">

    <div class="form-group">
        <label for="fullname">Name:</label>
        <input type="text" id="fullname" name="fullname" required>
    </div>

    <div class="form-group">
        <label for="contact">Contact Number:</label>
        <input type="text" id="contact" name="contact" required>
    </div>

    <div class="two-columns">
        <div class="form-group">
            <label for="date">Date:</label>
            <input type="date" id="date" name="date" required>
        </div>
        <div class="form-group">
            <label for="start_time">Start Time:</label>
            <input type="time" id="start_time" name="start_time" required min="13:00" max="23:59" value="">
        </div>
        <div class="form-group">
            <label for="end_time">End Time:</label>
            <input type="time" id="end_time" name="end_time" required min="13:00" max="23:59" value="">
        </div>
    </div>

    <div class="form-group">
        <label for="people">Number of Players:</label>
        <input type="number" id="people" name="people" min="8" max="8" required placeholder="Minimum of 8 players">
    </div>

    <div class="form-group">
        <label for="payment">Payment Method:</label>
        <select id="payment" name="payment" required onchange="handlePaymentChange()">
            <option value="" selected disabled>Select payment method</option>
            <option value="gcash">GCash</option>
            <option value="onsite">Onsite Payment</option>
        </select>
    </div>

    <!-- Reference Number Field (Inline) -->
    <div class="form-group reference-input" id="reference-field">
        <label for="reference_no">Reference Number:</label>
        <input type="text" id="reference_no" name="reference_no" placeholder="Enter 13-character reference number" maxlength="13">
    </div>

    <div class="form-group">
        <label for="total_payment">Total Payment (₱):</label>
        <input type="text" id="total_payment" name="total_payment" readonly>
    </div>

    <button type="button" onclick="confirmPayment()">Confirm Booking</button>
</form>
</div>

<!-- GCash Modal -->
<div id="payment-modal" class="modal">
    <div class="modal-content" id="payment-modal-content"></div>
</div>

<!-- Validation Modal -->
<div id="validation-modal" class="modal">
    <div class="modal-content">
        <h3>⚠️ Invalid</h3>
        <p id="validation-message">Please enter a valid reference number.</p>
        <div class="modal-btns">
            <button class="cancel-btn" onclick="closeValidationModal()">OK</button>
        </div>
    </div>
</div>

<!-- Duplicate Modal -->
<div id="duplicate-modal" class="modal">
    <div class="modal-content">
        <h3>⚠️ Duplicate Reference Number</h3>
        <p>This reference number is already used. Please enter a different one.</p>
        <div class="modal-btns">
            <button class="cancel-btn" onclick="closeDuplicateModal()">OK</button>
        </div>
    </div>
</div>

<!-- Booking Result Modal -->
<div id="booking-result-modal" class="modal">
    <div class="modal-content">
        <h3>Booking Result</h3>
        <p id="booking-result-message">Please wait...</p>
        <div class="modal-btns">
            <button class="confirm-btn" onclick="closeBookingResultModal()">OK</button>
        </div>
    </div>
</div>

<script>
const pricePerHour = 250;

function calculatePayment() {
    const start = document.getElementById('start_time').value;
    const end = document.getElementById('end_time').value;
    const method = document.getElementById('payment').value;
    const total = document.getElementById('total_payment');

    // Only calculate if both times are set
    if (!start || !end) {
        total.value = '';
        return;
    }

    // Parse hours and minutes
    const startH = parseInt(start.split(':')[0]);
    const startM = parseInt(start.split(':')[1]);
    const endH = parseInt(end.split(':')[0]);
    const endM = parseInt(end.split(':')[1]);

    // Calculate duration in hours
    let diff = (endH + endM/60) - (startH + startM/60);

    // Validate time
    if (diff <= 0) {
        total.value = '';
        alert('End time must be after start time.');
        return;
    }

    // Calculate base price
    let basePrice = diff * pricePerHour;

    // Apply discount for onsite (50% downpayment)
    let finalAmount = method === 'onsite' ? basePrice / 2 : basePrice;

    // Format to 2 decimal places
    total.value = finalAmount.toFixed(2);
}

// Add event listeners for all relevant fields
document.querySelectorAll('#start_time, #end_time, #payment')
.forEach(el => el.addEventListener('change', calculatePayment));

// Also trigger on input (for real-time update)
document.querySelectorAll('#start_time, #end_time, #payment')
forEach(el => el.addEventListener('input', calculatePayment));

// Prevent submission until valid
function validatePeople(){
    const people = parseInt(document.getElementById('people').value);
    if(people !== 8){ 
        alert('Number of players must be 8'); 
        document.getElementById('people').value=8; 
        return false; 
    }
    return true;
}

function handlePaymentChange() {
    calculatePayment();
    const method = document.getElementById('payment').value;
    const modal = document.getElementById('payment-modal');
    const modalContent = document.getElementById('payment-modal-content');
    const total = parseFloat(document.getElementById('total_payment').value);

    // Set common content
    modalContent.classList.add('gcash-style');
    modalContent.innerHTML = `
        <div class="gcash-card">
            <div class="gcash-logo"><img src="gcash.png" alt="GCash" /></div>
            <div class="gcash-qr"><img src="qr.png" alt="GCash QR" /></div>
            <div class="gcash-fee">Transfer fees may apply.</div>
            <div class="gcash-name">MET*RE SQ.**</div>
            <div class="gcash-meta">
                <div class="gcash-row"><span class="label">Mobile No.:</span><span class="value">+63 935 033 6111</span></div>
                <div class="gcash-row"><span class="label">Amount:</span><span class="value">₱${isNaN(total)?'0.00':total.toFixed(2)}</span></div>
            </div>
            <button class="gcash-ok" onclick="closePaymentModal()">OK</button>
        </div>`;

    // Adjust text for Onsite
    if(method === 'onsite') {
        modalContent.querySelector('.gcash-fee').textContent = 'Pay 50% downpayment via GCash.';
        modalContent.querySelector('.gcash-row .label').textContent = 'Downpayment:';
        modalContent.querySelector('.gcash-row .value').textContent = `₱${isNaN(total)?'0.00':total.toFixed(2)}`;
    }

    modal.style.display = 'flex';

    // Show or hide reference field
    const refField = document.getElementById('reference-field');
    refField.style.display = 'block'; // Always show for both GCash and Onsite
}

function closePaymentModal() {
    document.getElementById('payment-modal').style.display='none';
}

function confirmPayment() {
    const fullname = document.getElementById('fullname').value.trim();
    const contact = document.getElementById('contact').value.trim();
    const totalPayment = parseFloat(document.getElementById('total_payment').value);
    const method = document.getElementById('payment').value;
    const referenceNo = document.getElementById('reference_no').value.trim();

    // Basic validation
    if (!fullname || !contact || !totalPayment) {
        showValidationModal('⚠️ Please fill all required fields!');
        return;
    }

    // Get start and end times
    const startTime = document.getElementById('start_time').value;
    const endTime = document.getElementById('end_time').value;

    // Validate start and end times
    if (!startTime || !endTime) {
        showValidationModal('⚠️ Please select both start and end time.');
        return;
    }

    // Validate that end time is after start time
    const start = new Date(`2000-01-01T${startTime}`);
    const end = new Date(`2000-01-01T${endTime}`);

    if (end <= start) {
        showValidationModal('⚠️ End time must be after start time.');
        return;
    }

    // Validate reference number for both GCash and Onsite
    if (!referenceNo) {
        showValidationModal('⚠️ Please enter your reference number.');
        document.getElementById('reference_no').focus();
        return;
    }

    // Validate length: Must be exactly 13 characters
    if (referenceNo.length !== 13) {
        showValidationModal('⚠️ Reference number must be exactly 13 characters long.');
        document.getElementById('reference_no').focus();
        return;
    }

    // Optional: Validate format (alphanumeric only)
    const regex = /^[a-zA-Z0-9]+$/;
    if (!regex.test(referenceNo)) {
        showValidationModal('⚠️ Reference number can only contain letters and numbers.');
        document.getElementById('reference_no').focus();
        return;
    }

    // Check for duplicate reference number (real-time)
    fetch('check_reference.php?reference=' + encodeURIComponent(referenceNo))
        .then(response => response.json())
        .then(data => {
            if (data.exists) {
                showDuplicateModal();
                return;
            }

            // All validations passed → submit form
            const formData = new FormData(document.querySelector('form'));

            // Debug: Log form data
            console.log('Form Data:', Object.fromEntries(formData));

            fetch('confirm_booking.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(result => {
                if (result.includes('success')) {
                    showBookingSuccessModal();
                } else {
                    showBookingErrorModal();
                }
            })
            .catch(error => {
                console.log('Error:', error);
                showBookingErrorModal();
            });

        })
        .catch(error => {
            console.log('Error:', error);
            showValidationModal('⚠️ An error occurred while checking the reference number. Please try again.');
        });
}

// Show Validation Modal (for general errors)
function showValidationModal(message) {
    document.getElementById('validation-message').textContent = message;
    document.getElementById('validation-modal').style.display = 'flex';
}

function closeValidationModal() {
    document.getElementById('validation-modal').style.display = 'none';
}

// Show Duplicate Modal (for duplicate reference number)
function showDuplicateModal() {
    document.getElementById('duplicate-modal').style.display = 'flex';
}

function closeDuplicateModal() {
    document.getElementById('duplicate-modal').style.display = 'none';
}

// Show Booking Success Modal
function showBookingSuccessModal() {
    document.getElementById('booking-result-message').textContent = '✅ Your booking has been confirmed!';
    document.getElementById('booking-result-modal').style.display = 'flex';
    setTimeout(() => {
        window.location.href = 'dashboard.php';
    }, 3000);
}

// Show Booking Error Modal
function showBookingErrorModal() {
    document.getElementById('booking-result-message').textContent = '❌ An error occurred. Please try again.';
    document.getElementById('booking-result-modal').style.display = 'flex';
    setTimeout(() => {
        document.getElementById('booking-result-modal').style.display = 'none';
    }, 3000);
}

// Close Booking Result Modal
function closeBookingResultModal() {
    document.getElementById('booking-result-modal').style.display = 'none';
}

// Initialize on page load
window.addEventListener('DOMContentLoaded', () => {
    calculatePayment();
});
</script>

</body>
</html>