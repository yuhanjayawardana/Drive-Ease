// ============================================================
// DRIVEREASE - Main JavaScript
// ============================================================

document.addEventListener('DOMContentLoaded', function () {

    // Initialize Flatpickr date pickers
    if (document.getElementById('start_date')) {
        flatpickr('#start_date', {
            minDate: 'today',
            dateFormat: 'Y-m-d',
            onChange: function (selectedDates) {
                if (selectedDates[0] && endPicker) {
                    endPicker.set('minDate', selectedDates[0]);
                }
                calculateTotal();
            }
        });
    }
    var endPicker = null;
    if (document.getElementById('end_date')) {
        endPicker = flatpickr('#end_date', {
            minDate: 'today',
            dateFormat: 'Y-m-d',
            onChange: calculateTotal
        });
    }

    // Booking total calculator
    function calculateTotal() {
        var startVal = document.getElementById('start_date') ? document.getElementById('start_date').value : '';
        var endVal = document.getElementById('end_date') ? document.getElementById('end_date').value : '';
        var dailyRate = parseFloat(document.getElementById('daily_rate') ? document.getElementById('daily_rate').value : 0);
        var deposit = parseFloat(document.getElementById('deposit_amount') ? document.getElementById('deposit_amount').value : 0);

        if (startVal && endVal && dailyRate) {
            var start = new Date(startVal);
            var end = new Date(endVal);
            var days = Math.ceil((end - start) / (1000 * 60 * 60 * 24));
            if (days < 1) days = 1;
            var rental = days * dailyRate;
            var total = rental + deposit;

            var daysEl = document.getElementById('calc_days');
            var rentalEl = document.getElementById('calc_rental');
            var depositEl = document.getElementById('calc_deposit');
            var totalEl = document.getElementById('calc_total');
            var totalInput = document.getElementById('total_amount');

            if (daysEl) daysEl.textContent = days + ' day(s)';
            if (rentalEl) rentalEl.textContent = 'Rs. ' + rental.toLocaleString('en-LK', {minimumFractionDigits: 2});
            if (depositEl) depositEl.textContent = 'Rs. ' + deposit.toLocaleString('en-LK', {minimumFractionDigits: 2});
            if (totalEl) totalEl.textContent = 'Rs. ' + total.toLocaleString('en-LK', {minimumFractionDigits: 2});
            if (totalInput) totalInput.value = total.toFixed(2);

            var summaryBox = document.getElementById('booking_summary');
            if (summaryBox) summaryBox.style.display = 'block';
        }
    }

    // Image preview for vehicle upload
    var imgInput = document.getElementById('vehicle_image');
    if (imgInput) {
        imgInput.addEventListener('change', function () {
            var preview = document.getElementById('img_preview');
            if (this.files && this.files[0]) {
                var reader = new FileReader();
                reader.onload = function (e) {
                    if (!preview) {
                        preview = document.createElement('img');
                        preview.id = 'img_preview';
                        preview.className = 'mt-2 rounded img-thumbnail';
                        preview.style.maxHeight = '200px';
                        imgInput.parentNode.appendChild(preview);
                    }
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                };
                reader.readAsDataURL(this.files[0]);
            }
        });
    }

    // Star rating input
    var starInputs = document.querySelectorAll('.star-input input');
    starInputs.forEach(function (input) {
        input.addEventListener('change', function () {
            var labels = document.querySelectorAll('.star-input label');
            var val = parseInt(this.value);
            labels.forEach(function (lbl, i) {
                lbl.style.color = (i < val) ? '#ffc107' : '#ddd';
            });
        });
    });

    // Auto-dismiss alerts
    setTimeout(function () {
        var alerts = document.querySelectorAll('.alert.auto-dismiss');
        alerts.forEach(function (a) {
            var bsAlert = bootstrap.Alert.getOrCreateInstance(a);
            bsAlert.close();
        });
    }, 4000);

    // Confirm delete dialogs
    document.querySelectorAll('[data-confirm]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            if (!confirm(this.dataset.confirm)) {
                e.preventDefault();
            }
        });
    });

    // Flash sale toggle handler
    var flashToggle = document.getElementById('flash_toggle');
    if (flashToggle) {
        flashToggle.addEventListener('change', function () {
            var flashFields = document.getElementById('flash_fields');
            if (flashFields) {
                flashFields.style.display = this.checked ? 'block' : 'none';
            }
        });
    }
});
