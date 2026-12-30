const doctor = document.getElementById('doctor');
const date = document.getElementById('appointment-date');
const time = document.getElementById('appointment-time');
const status = document.getElementById('slot-status');

if (doctor && date && time && status) {
    let latestRequest = 0;

    async function loadSlots() {
        const request = ++latestRequest;
        const previous = time.value;
        time.replaceChildren(new Option('Select a time', ''));

        if (!doctor.value || !date.value) {
            status.textContent = 'Select a doctor and date to see available times.';
            time.disabled = true;
            return;
        }

        time.disabled = true;
        status.textContent = 'Checking available times...';

        try {
            const query = new URLSearchParams({
                availability: '1',
                doctor_id: doctor.value,
                date: date.value
            });
            const response = await fetch('index.php?' + query, { cache: 'no-store' });
            const data = await response.json();

            if (request !== latestRequest) return;
            if (!response.ok || !Array.isArray(data.slots)) {
                throw new Error('Availability unavailable');
            }

            data.slots.forEach(slot => {
                time.add(new Option(slot.label, slot.value));
            });

            if (data.slots.some(slot => slot.value === previous)) {
                time.value = previous;
            }

            time.disabled = false;
            status.textContent = data.slots.length
                ? 'Available appointment times are shown above.'
                : 'No available times for this date. Please choose another date.';
        } catch (error) {
            if (request !== latestRequest) return;
            status.textContent = 'Could not load times. Change the date or doctor to try again.';
            time.disabled = false;
        }
    }

    doctor.addEventListener('change', loadSlots);
    date.addEventListener('change', loadSlots);
    document.querySelectorAll('.choose-doctor').forEach(link => {
        link.addEventListener('click', event => {
            event.preventDefault();
            doctor.value = link.dataset.doctor;
            loadSlots();
            document.getElementById('booking').scrollIntoView();
            doctor.focus({ preventScroll: true });
        });
    });

    if (!doctor.value || !date.value) {
        time.disabled = true;
    } else {
        loadSlots();
    }

    document.getElementById('booking-form').addEventListener('submit', event => {
        if (!time.value || time.disabled) {
            event.preventDefault();
            status.textContent = 'Please select an available appointment time before booking.';
        }
    });
}
