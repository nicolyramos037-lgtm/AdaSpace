(() => {
  'use strict';
  const form = document.getElementById('ada-form');
  if (!form) return;
  const steps = Array.from(form.querySelectorAll('.ada-step'));
  const progress = document.querySelector('.ada-progress');
  const bar = document.querySelector('.ada-progress-fill');
  const counter = document.getElementById('ada-step-count');
  const back = document.getElementById('ada-back');
  const next = document.getElementById('ada-next');
  const submit = document.getElementById('ada-submit');
  const error = document.getElementById('ada-validation');
  let current = 0;

  function render() {
    steps.forEach((step, index) => {
      step.hidden = index !== current;
      // Campos das outras etapas continuam sendo enviados com o formulário.
    });
    counter.textContent = `Etapa ${current + 1} de ${steps.length}`;
    progress.setAttribute('aria-valuenow', String(current + 1));
    bar.style.width = `${((current + 1) / steps.length) * 100}%`;
    back.hidden = current === 0;
    next.hidden = current === steps.length - 1;
    submit.hidden = current !== steps.length - 1;
    error.hidden = true;
  }

  function validStep(index) {
    const panel = steps[index];
    let valid = false;
    if (index === 0) valid = !!panel.querySelector('input[name="nivel_ti"]:checked');
    if (index === 1) valid = !!panel.querySelector('select[name="objetivo"]').value;
    if (index === 2) valid = !!panel.querySelector('input[name="areas[]"]:checked');
    if (!valid) {
      error.textContent = index === 2 ? 'Selecione pelo menos uma área de interesse.' : 'Selecione uma opção antes de continuar.';
      error.hidden = false;
      const first = panel.querySelector('input, select');
      if (first) first.focus();
    }
    return valid;
  }
  next.addEventListener('click', () => { if (validStep(current)) { current += 1; render(); document.getElementById('ada-step-count').focus?.(); } });
  back.addEventListener('click', () => { if (current > 0) { current -= 1; render(); } });
  form.addEventListener('submit', event => {
    for (let index = 0; index < steps.length; index += 1) {
      if (!validStep(index)) {
        event.preventDefault();
        current = index;
        render();
        validStep(index);
        return;
      }
    }
    // Só o PHP processa e persiste as respostas; não há endpoints fictícios.
  });
  // Estado inicial: o conteúdo fica totalmente visível caso o JS não execute.
  render();
})();
