function showConnectivity() {
    const banner = document.getElementById('offline-notice');
    if (banner) banner.hidden = navigator.onLine;
    document.querySelectorAll('form button[type="submit"], form button:not([type])').forEach(button => {
        if (!navigator.onLine) {
            if (!button.hasAttribute('data-offline-disabled')) button.dataset.offlineDisabled = String(button.disabled);
            button.disabled = true;
        } else if (button.hasAttribute('data-offline-disabled')) {
            button.disabled = button.dataset.offlineDisabled === 'true';
            delete button.dataset.offlineDisabled;
        }
    });
}

function moneyDigits(value) {
    if (value === '') return '0';

    let integer;
    let fraction = '';
    if (value.includes(',')) {
        if ((value.match(/,/g) || []).length !== 1) return null;
        [integer, fraction] = value.split(',');
        if (integer.includes('.') && !/^\d{1,3}(?:\.\d{3})+$/.test(integer)) return null;
        integer = integer.replaceAll('.', '');
    } else if (/^\d{1,3}(?:\.\d{3})+$/.test(value)) {
        integer = value.replaceAll('.', '');
    } else if (value.includes('.')) {
        if ((value.match(/\./g) || []).length !== 1) return null;
        [integer, fraction] = value.split('.');
    } else {
        integer = value;
    }

    if (!/^\d{1,13}$/.test(integer) || !/^\d{0,2}$/.test(fraction)) return null;
    return `${integer}${fraction.padEnd(2, '0')}`.replace(/^0+(?=\d)/, '');
}

function formatMoneyDigits(digits, grouped = true) {
    const padded = digits.padStart(3, '0');
    let integer = padded.slice(0, -2).replace(/^0+(?=\d)/, '');
    if (grouped) integer = integer.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    return `${integer},${padded.slice(-2)}`;
}

function initializeMoneyInputs() {
    document.querySelectorAll('input[inputmode="decimal"]').forEach(input => {
        const initialDigits = moneyDigits(input.value);
        input.dataset.moneyDigits = initialDigits ?? '0';
        if (input.value !== '' || input.required) input.value = formatMoneyDigits(input.dataset.moneyDigits);
        input.setCustomValidity(initialDigits === null ? 'Informe um valor válido com até duas casas decimais.' : '');

        function updateAmount(nextDigits) {
            const normalized = nextDigits.replace(/^0+(?=\d)/, '');
            if (normalized.length > 15) {
                input.setCustomValidity('O valor excede o limite permitido.');
                return;
            }
            input.dataset.moneyDigits = normalized || '0';
            input.value = formatMoneyDigits(input.dataset.moneyDigits);
            input.setCustomValidity('');
            input.setSelectionRange(input.value.length, input.value.length);
        }

        input.addEventListener('focus', () => input.setSelectionRange(input.value.length, input.value.length));
        input.addEventListener('beforeinput', event => {
            if (event.inputType.startsWith('delete')) {
                event.preventDefault();
                if (!input.required && input.dataset.moneyDigits.length <= 1) {
                    input.dataset.moneyDigits = '0';
                    input.value = '';
                    input.setCustomValidity('');
                } else updateAmount(input.dataset.moneyDigits.slice(0, -1) || '0');
            } else if (event.inputType.startsWith('insert') && event.inputType !== 'insertFromPaste') {
                event.preventDefault();
                const digits = (event.data ?? '').replace(/\D/g, '');
                if (digits) updateAmount(input.dataset.moneyDigits + digits);
            } else if (event.inputType === 'insertFromPaste') {
                event.preventDefault();
            }
        });
        input.addEventListener('paste', event => {
            event.preventDefault();
            const pasted = (event.clipboardData?.getData('text') ?? '').trim();
            const digits = moneyDigits(pasted);
            if (digits === null || pasted === '') {
                input.setCustomValidity('Informe um valor válido com até duas casas decimais.');
                return;
            }
            updateAmount(digits);
        });
        input.form?.addEventListener('submit', () => {
            if (input.value !== '') input.value = formatMoneyDigits(input.dataset.moneyDigits, false);
        });
    });
}

initializeMoneyInputs();
showConnectivity();
window.addEventListener('online', showConnectivity);
window.addEventListener('offline', showConnectivity);
if ('serviceWorker' in navigator && window.isSecureContext) {
    let requestedUpdate = false;
    navigator.serviceWorker.register('/sw.js').then(registration => {
        const button = document.getElementById('app-update');
        function offerUpdate() { if (button && registration.waiting) button.hidden = false; }
        offerUpdate();
        registration.addEventListener('updatefound', () => registration.installing?.addEventListener('statechange', offerUpdate));
        button?.addEventListener('click', () => { if (registration.waiting) { requestedUpdate = true; registration.waiting.postMessage({ type: 'SKIP_WAITING' }); } });
    }).catch(() => { /* A aplicação segue disponível sem instalação PWA. */ });
    navigator.serviceWorker.addEventListener('controllerchange', () => { if (requestedUpdate) window.location.reload(); });
}

// Small form behavior; the server independently validates incompatible options.
document.querySelectorAll('[data-card-purchase]').forEach(form => {
    const recurring = form.querySelector('[data-recurring]');
    const installment = form.querySelector('[data-installment]');
    const duration = form.querySelector('[data-duration]');
    function toggleGroup(selector, enabled) {
        const group = form.querySelector(selector);
        group.hidden = !enabled;
        group.querySelectorAll('input, select').forEach(input => { input.disabled = !enabled; });
    }
    function updateOptions() {
        if (recurring.checked) installment.checked = false;
        toggleGroup('[data-installment-toggle]', !recurring.checked);
        toggleGroup('[data-installment-fields]', !recurring.checked && installment.checked);
        toggleGroup('[data-recurrence-fields]', recurring.checked);
        toggleGroup('[data-duration-fields]', recurring.checked && duration.checked);
    }
    [recurring, installment, duration].forEach(input => input.addEventListener('change', updateOptions));
    updateOptions();
});


// Custom debt kinds remain server-validated when JavaScript is unavailable.
document.querySelectorAll('[data-debt-type]').forEach(form => {
    const kind = form.querySelector('[data-debt-kind]');
    const group = form.querySelector('[data-custom-debt-kind]');
    const input = group.querySelector('input');
    function updateCustomKind() {
        const other = kind.value === 'other';
        group.hidden = !other;
        input.disabled = !other;
        input.required = other;
    }
    kind.addEventListener('change', updateCustomKind);
    updateCustomKind();
});
