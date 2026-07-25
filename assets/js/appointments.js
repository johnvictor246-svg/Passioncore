'use strict';

(() => {
    const form = document.querySelector('[data-appointment-form]');
    if (!form) return;

    const department = form.querySelector('#department_id');
    const doctor = form.querySelector('#doctor_id');
    const date = form.querySelector('#appointment_date');
    const time = form.querySelector('#appointment_time');
    const message = form.querySelector('[data-slot-message]');
    const doctorOptions = [...doctor.options].slice(1);
    const selectedDoctor = doctor.value;

    function filterDoctors() {
        const departmentId = department.value;
        doctorOptions.forEach((option) => {
            option.hidden = departmentId !== '' && option.dataset.department !== departmentId;
        });
        if (doctor.selectedOptions[0]?.hidden) doctor.value = '';
        loadSlots();
    }

    async function loadSlots() {
        time.innerHTML = '<option value="">Loading available slots…</option>';
        message.textContent = '';
        if (!doctor.value || !date.value) {
            time.innerHTML = '<option value="">Select doctor and date first</option>';
            return;
        }
        try {
            const url = new URL(form.dataset.slotsUrl, window.location.origin);
            url.searchParams.set('doctor_id', doctor.value);
            url.searchParams.set('date', date.value);
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            const data = await response.json();
            time.innerHTML = '<option value="">Select time</option>';
            data.slots.forEach((slot) => {
                const option = new Option(slot.label, slot.value);
                if (slot.value === time.dataset.selected) option.selected = true;
                time.add(option);
            });
            if (!data.slots.length) message.textContent = data.message;
        } catch {
            time.innerHTML = '<option value="">Unable to load slots</option>';
            message.textContent = 'Refresh the page and try again.';
        }
    }

    department.addEventListener('change', filterDoctors);
    doctor.addEventListener('change', loadSlots);
    date.addEventListener('change', loadSlots);
    if (selectedDoctor) doctor.value = selectedDoctor;
    filterDoctors();
})();
