const clinicHours = {
    open: '08:00',
    break: '12:00',
    continue: '13:30',
    close: '17:00'
};

document.getElementById('petGroup').addEventListener('change', function() {
    const petGroup = this.value;
    const typeSelect = document.getElementById('petType');
    const typeContainer = document.getElementById('typeContainer');
    
    typeSelect.innerHTML = '';

    let types = [];
    
    if (petGroup === 'Mammals') {
        types = ['Dog', 'Cat', 'Rabbit/Bunny', 'Guinea Pigs', 'Hamster', 'Ferrets', 'Mice', 'Pig'];
    } else if (petGroup === 'Birds') {
        types = ['Parakeet', 'Cockatiel', 'Dove', 'Finch', 'Parrot'];
    } else if (petGroup === 'Reptiles') {
        types = ['Bearded Dragon', 'Gecko', 'Python', 'Snake', 'Chameleon'];
    }
    else if (petGroup === 'Amphibians') {
        types = ['Axolotl', 'Salamander', 'Frog', 'Newt'];
    }

    if (types.length > 0) {
        types.forEach(type => {
            const option = document.createElement('option');
            option.value = type.toLowerCase().replace(/\s+/g, '-'); 
            option.textContent = type;
            typeSelect.appendChild(option);
        });
        typeContainer.classList.remove('hidden');
    } else {
        typeContainer.classList.add('hidden');
    }
});


 function selectAvailableTimes(selectDate) {
    const availableTime = document.getElementById('availableTime');
    availableTime.innerHTML = '';

    const startTime = new Date(`2025-02-21T${clinicHours.open}:00`);
    const breakTime = new Date(`2025-02-21T${clinicHours.break}:00`);
    const continueTime = new Date(`2025-02-21T${clinicHours.continue}:00`);
    const endTime = new Date(`2025-02-21T${clinicHours.close}:00`);

    for (let time = startTime; time < endTime; time.setMinutes(time.getMinutes() + 30)) {
        if (time >= breakTime && time < continueTime) {
            continue;
        }
        const option = document.createElement('option');
        option.value = time.toTimeString().slice(0, 5);
        option.textContent = option.value;
        availableTime.appendChild(option);
    }
}

document.getElementById('checkAvailability').addEventListener('click', function() {
    const selectedDate = document.getElementById('datePicker').value;
    const result = document.getElementById('result');
    const timeSelection = document.getElementById('timeSelection');

    const unavailableDates = ['2025-02-21'];

    if (selectedDate) {
        if (unavailableDates.includes(selectedDate)) {
            result.textContent = 'Sorry, the selected date is not available.';
            result.style.color = 'red';
            timeSelection.classList.add('secret');
        } 
        else {
            result.textContent = 'The selected date is available!';
            result.style.color = 'green';
            timeSelection.classList.remove('secret');
            selectAvailableTimes();
        }
    }
    else {
        result.textContent = 'Please select a date.';
        result.style.color = 'orange';
        timeSelection.classList.add('secret');
    }
});

document.getElementById('confirmation').addEventListener('click', function() {
    const selectedDate = document.getElementById('datePicker').value;
    const selectedTime = document.getElementById('availableTime').value;
    const result = document.getElementById('result');

    if (selectedDate && selectedTime) {
        result.textContent = `Your appointment is confirmed for ${selectedDate} at ${selectedTime}. Thank you!`;
        result.style.color = 'green';
    } else {
        result.textContent = 'Please enter date and time to appoint your schedule.';
        result.style.color = 'orange';
    }
});
