'use strict';

document.querySelectorAll('[data-senha]').forEach(button => {
    const input = document.getElementById(button.dataset.senha);
    const label = button.getAttribute('aria-label').replace('Mostrar ', '');
    button.hidden = false;
    button.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(show));
        button.setAttribute('aria-label', (show ? 'Ocultar ' : 'Mostrar ') + label);
    });
});

document.querySelectorAll('[data-dialogo]').forEach(button => {
    const dialog = document.getElementById(button.dataset.dialogo);
    button.hidden = false;
    button.addEventListener('click', () => dialog.showModal());
});

const confirmation = document.getElementById('confirmar_senha');
if (confirmation) {
    const password = document.getElementById('senha');
    const validate = () => confirmation.setCustomValidity(
        confirmation.value && confirmation.value !== password.value ? 'As senhas precisam ser iguais.' : ''
    );
    confirmation.addEventListener('input', validate);
    password.addEventListener('input', validate);
}

const logo = document.getElementById('logo_empresa');
if (logo) {
    const caption = document.getElementById('logo-legenda');
    logo.dataset.arquivoPronto = '';
    logo.addEventListener('change', () => {
        const file = logo.files[0];
        logo.setCustomValidity(file?.size > 5 * 1024 * 1024 ? 'Selecione um arquivo de até 5 MB.' : '');
        caption.textContent = file?.name || 'Adicione o logotipo da sua empresa';
        logo.reportValidity();
    });
}

const description = document.getElementById('descricao');
if (description) {
    const counter = document.getElementById('descricao-contagem');
    const count = () => { counter.textContent = description.value.length + ' / 500'; };
    description.addEventListener('input', count);
    count();
}

document.querySelectorAll('[data-etapas]').forEach(form => {
    const steps = [...form.querySelectorAll('[data-etapa]')];
    const progress = [...form.closest('.onboard-panel').querySelectorAll('.acesso-etapas li')];
    const back = form.querySelector('[data-voltar]');
    const next = form.querySelector('[data-continuar]');
    const submit = form.querySelector('button[type=submit]');
    const error = form.querySelector('[data-erro-etapa]');
    const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
    let current = 0;
    let stepAnimation;

    function showStep(index, focus = true) {
        const direction = Math.sign(index - current);
        stepAnimation?.cancel();
        current = index;
        steps.forEach((step, position) => { step.hidden = position !== index; });
        progress.forEach((item, position) => {
            if (position === index) item.setAttribute('aria-current', 'step');
            else item.removeAttribute('aria-current');
            item.classList.toggle('etapa-concluida', position < index);
        });
        back.hidden = index === 0;
        next.hidden = index === steps.length - 1;
        submit.hidden = !next.hidden;
        error.hidden = true;

        form.querySelectorAll('[data-resumo]').forEach(item => {
            const fields = [...form.querySelectorAll(`[name="${item.dataset.resumo}"]`)];
            const selected = fields.filter(field => field.matches(':checked') || !field.matches('input[type=radio], input[type=checkbox]'));
            item.textContent = selected.map(field => {
                if (field.matches(':checked')) return field.labels[0].querySelector('span').textContent.replace(/\s+/g, ' ').trim();
                if (field instanceof HTMLSelectElement) return field.selectedOptions[0]?.textContent;
                return field.value;
            }).filter(Boolean).join(', ');
        });

        if (focus) {
            const heading = steps[index].querySelector('h1, h2');
            heading.tabIndex = -1;
            heading.focus();
            if (direction && !reducedMotion.matches && steps[index].animate) {
                stepAnimation = steps[index].animate(
                    [{ opacity: .55, translate: `${direction * 9}px 0` }, { opacity: 1, translate: '0 0' }],
                    { duration: 210, easing: 'ease-out' }
                );
            }
        }
    }

    function validateStep(index) {
        const step = steps[index];
        const invalid = [...step.querySelectorAll('input,select,textarea')].find(field => !field.validity.valid);
        const minimum = step.querySelector('[data-selecao-minima]');
        if (!invalid && (!minimum || minimum.querySelector(':checked'))) return true;
        if (current !== index) showStep(index);
        if (invalid) {
            invalid.reportValidity();
        } else {
            error.textContent = 'Selecione pelo menos uma área de interesse.';
            error.hidden = false;
            minimum.querySelector('input').focus();
        }
        return false;
    }

    next.addEventListener('click', () => {
        if (validateStep(current)) showStep(current + 1);
    });
    back.addEventListener('click', () => showStep(current - 1));
    form.noValidate = true;
    form.addEventListener('submit', event => {
        if (current < steps.length - 1) {
            event.preventDefault();
            next.click();
            return;
        }
        if (!steps.every((step, index) => validateStep(index))) event.preventDefault();
    });
    showStep(0, false);
});
