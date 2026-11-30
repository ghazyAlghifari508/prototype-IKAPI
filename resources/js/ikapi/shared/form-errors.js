/*
| Shared form error helpers (B9).
|
| These helpers only write into markup that already exists. They do not create new UI and they never
| change a field's value (important for password/secret fields). A PIC adds
|   <p data-ikapi-error-for="email" class="...existing error classes..."></p>
| next to its field and calls applyFormErrors(form, error.errors).
|
| Server-side validation remains authoritative; this is presentation only.
*/

export function clearFormErrors(form) {
    if (!form) return;
    form.querySelectorAll('[data-ikapi-error-for]').forEach((el) => {
        el.textContent = '';
        el.classList.add('hidden');
    });
}

/*
| Returns the number of rendered field errors.
| errors shape: { field: ['message', ...] } (Laravel JSON validation format).
*/
export function applyFormErrors(form, errors) {
    if (!form || !errors || typeof errors !== 'object') return 0;

    let rendered = 0;

    Object.keys(errors).forEach((field) => {
        const target = form.querySelector(`[data-ikapi-error-for="${CSS.escape(field)}"]`);
        if (!target) return;

        const messages = Array.isArray(errors[field]) ? errors[field] : [errors[field]];
        target.textContent = messages.filter((m) => typeof m === 'string' && m !== '').join(' ');
        target.classList.remove('hidden');
        rendered += 1;
    });

    return rendered;
}

export function setSubmitting(form, submitting) {
    if (!form) return;
    const controls = form.querySelectorAll('button[type="submit"], input[type="submit"]');
    controls.forEach((control) => {
        control.disabled = submitting;
        control.classList.toggle('opacity-70', submitting);
        control.classList.toggle('cursor-not-allowed', submitting);
        if (submitting) control.setAttribute('aria-busy', 'true');
        else control.removeAttribute('aria-busy');
    });
}
