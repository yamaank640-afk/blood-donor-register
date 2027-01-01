'use strict';

const form = document.querySelector('#donor-form');
const summary = document.querySelector('#error-summary');
const controls = Array.from(form.querySelectorAll('[required]'));

function validationMessage(control) {
    const value = control.value.replace(/^[ \t\r\n\v\0]+|[ \t\r\n\v\0]+$/g, '');
    switch (control.id) {
        case 'name':
        case 'city': {
            const label = control.id === 'name' ? 'name' : 'city';
            if (!value) {
                return control.id === 'name' ? 'Enter the donor name.' : 'Enter the city.';
            }
            const limit = Number(control.dataset.limit);
            return Array.from(value).length > limit
                ? `Enter a ${label} of at most ${limit} characters.` : '';
        }
        case 'blood_group':
            return value ? '' : 'Select a blood group.';
        case 'phone': {
            const { prefix, limit } = control.dataset;
            if (!control.value) {
                return 'Enter the phone number.';
            }
            if (!control.validity.patternMismatch) {
                return '';
            }
            if (!/^[0-9]+$/.test(control.value)) {
                return 'Use only digits 0–9 in the phone number.';
            }
            if (control.value.length !== Number(limit)) {
                return `Enter exactly ${limit} digits for the phone number.`;
            }
            return `Start the phone number with ${prefix}.`;
        }
        case 'last_donation':
            if (!value || control.validity.badInput || control.validity.rangeUnderflow) {
                return 'Enter a valid last donation date.';
            }
            return control.validity.rangeOverflow ? 'Choose today or an earlier date for the last donation.' : '';
    }
}

form.addEventListener('submit', (event) => {
    const list = summary.querySelector('ul');
    list.replaceChildren();

    for (const control of controls) {
        const message = validationMessage(control);
        const error = document.getElementById(`${control.id}-error`);
        const descriptions = control.id === 'phone' ? ['phone-hint'] : [];
        error.textContent = message;
        error.hidden = !message;
        if (message) {
            control.setAttribute('aria-invalid', 'true');
            descriptions.push(error.id);

            const item = document.createElement('li');
            const link = document.createElement('a');
            link.href = `#${control.id}`;
            link.textContent = message;
            item.append(link);
            list.append(item);
        } else {
            control.removeAttribute('aria-invalid');
        }
        if (descriptions.length) {
            control.setAttribute('aria-describedby', descriptions.join(' '));
        } else {
            control.removeAttribute('aria-describedby');
        }
    }

    summary.hidden = list.childElementCount === 0;
    if (!summary.hidden) {
        event.preventDefault();
        summary.focus();
    }
});

const confirmation = document.querySelector('#delete-confirmation');
if (confirmation && typeof confirmation.showModal === 'function') {
    const cancel = confirmation.querySelector('#cancel-delete');
    confirmation.close();
    confirmation.showModal();
    confirmation.addEventListener('cancel', (event) => {
        event.preventDefault();
        cancel.click();
    });
}

const search = document.querySelector('#search-name');
if (search) {
    const table = document.querySelector('.table-scroll');
    const body = table.querySelector('tbody');
    const count = document.querySelector('#record-count');
    const total = count.textContent;
    const normalize = text => text.trim().toLowerCase().replace(/\s+/g, ' ');
    const donors = Array.from(body.rows, row => ({
        row,
        name: normalize(row.querySelector('.full-name').textContent)
    }));

    function filterDonors() {
        const query = normalize(search.value);
        const exact = [];
        const starts = [];
        const partial = [];
        for (const { row, name } of donors) {
            if (name === query) exact.push(row);
            else if (name.startsWith(query)) starts.push(row);
            else if (name.includes(query)) partial.push(row);
        }
        body.replaceChildren(...exact, ...starts, ...partial);
        const matches = body.rows.length;
        count.textContent = query ? `${matches} of ${donors.length} donors` : total;
        table.hidden = matches === 0;
        table.scrollLeft = 0;
        document.querySelector('.scroll-hint').hidden = table.hidden;
        document.querySelector('.no-results').hidden = !table.hidden;
    }

    search.closest('.donor-search').hidden = false;
    search.addEventListener('input', filterDonors);
    document.querySelector('#clear-search').addEventListener('click', () => {
        search.value = '';
        filterDonors();
        search.focus();
    });
    if (search.value) filterDonors();
}
