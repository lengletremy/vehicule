document.addEventListener('DOMContentLoaded', function() {
    const bookingForm = document.getElementById('vehicle-booking-form');
    const startDate = document.getElementById('start_date');
    const endDate = document.getElementById('end_date');
    const over25Checkbox = document.getElementById('cbtest-19');

    initTimeSelectors();

    if (bookingForm) {
        bookingForm.addEventListener('submit', function(e) {
            storeOver25Status();
            if (!validateDates()) {
                e.preventDefault();
                alert('La date et l\'heure de retour doivent être après la date et l\'heure de départ.');
                return false;
            }
        });
    }

    if (over25Checkbox) {
        over25Checkbox.addEventListener('change', storeOver25Status);
    }

    if (startDate) {
        startDate.min = formatDate(new Date());

        startDate.addEventListener('change', function() {
            if (endDate) {
                endDate.min = startDate.value;
                if (new Date(endDate.value) < new Date(startDate.value)) {
                    endDate.value = startDate.value;
                }
            }
        });
    }

    function validateDates() {
        if (!startDate || !endDate) return true;

        const startTime = document.getElementById('start_time');
        const endTime = document.getElementById('end_time');

        if (!startTime || !endTime) return true;

        const startDateTime = new Date(startDate.value + 'T' + startTime.value);
        const endDateTime = new Date(endDate.value + 'T' + endTime.value);

        return endDateTime > startDateTime;
    }

    function initTimeSelectors() {
        generateTimeOptions('start_time');
        generateTimeOptions('end_time');
    }

    function storeOver25Status() {
        if (!over25Checkbox) return;

        const isChecked = over25Checkbox.checked;

        jQuery.ajax({
            url: vb_ajax_object?.ajax_url || ajaxurl,
            type: 'POST',
            data: {
                action: 'store_over_25_status',
                over_25: isChecked ? 1 : 0,
                nonce: vb_ajax_object?.nonce || ''
            }
        });
    }

    function generateTimeOptions(selectId, selectedTime = null) {
        const select = document.getElementById(selectId);
        if (!select) return;

        select.innerHTML = '';

        for (let hour = 8; hour < 19; hour++) {
            for (let min = 0; min < 60; min += 30) {
                const h = hour.toString().padStart(2, '0');
                const m = min.toString().padStart(2, '0');
                const time = `${h}:${m}`;

                const option = document.createElement('option');
                option.value = time;
                option.textContent = time;

                if (time === selectedTime) {
                    option.selected = true;
                }

                select.appendChild(option);
            }
        }

        const lastOption = document.createElement('option');
        lastOption.value = '19:00';
        lastOption.textContent = '19:00';

        if (selectedTime === '19:00') {
            lastOption.selected = true;
        }

        select.appendChild(lastOption);
    }

    function formatDate(date) {
        const year = date.getFullYear();
        const month = (date.getMonth() + 1).toString().padStart(2, '0');
        const day = date.getDate().toString().padStart(2, '0');
        return `${year}-${month}-${day}`;
    }
});