(() => {
  const form = document.querySelector('.register-form');
  if (!form) return;

  const steps = [...form.querySelectorAll('[data-registration-step]')];
  const progress = form.querySelector('.registration-progress');
  const controls = form.querySelector('.registration-controls');
  const back = form.querySelector('[data-step-back]');
  const next = form.querySelector('[data-step-next]');
  const submit = form.querySelector('[data-step-submit]');
  if (!steps.length || !progress || !controls || !back || !next || !submit) return;

  let current = Math.max(0, steps.findIndex(step => step.querySelector('.field-error')));
  const show = () => {
    steps.forEach((step, index) => { step.hidden = index !== current; });
    progress.querySelector('[data-step-label]').textContent = `Étape ${current + 1} sur ${steps.length} · ${steps[current].dataset.registrationStep}`;
    progress.querySelector('progress').value = current + 1;
    back.hidden = current === 0;
    next.hidden = current === steps.length - 1;
    submit.hidden = current !== steps.length - 1;
  };
  const valid = step => {
    for (const field of step.querySelectorAll('input, select, textarea')) {
      if (!field.reportValidity()) return false;
    }
    return true;
  };
  next.addEventListener('click', () => {
    if (valid(steps[current])) { current++; show(); }
  });
  back.addEventListener('click', () => { if (current > 0) { current--; show(); } });
  form.noValidate = true;
  form.addEventListener('submit', event => {
    for (let index = 0; index < steps.length; index++) {
      const invalid = [...steps[index].querySelectorAll('input, select, textarea')].find(field => !field.validity.valid);
      if (invalid) {
        event.preventDefault(); current = index; show(); invalid.reportValidity(); return;
      }
    }
  });
  progress.hidden = false;
  controls.hidden = false;
  show();
})();
