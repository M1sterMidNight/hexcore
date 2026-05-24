// Contadores de caracteres e validação inline — carregado em todas as páginas
// Campos com data-counter mostram contador; outros têm só maxlength silencioso

function initCharCounters() {
  document.querySelectorAll('input[maxlength], textarea[maxlength]').forEach(field => {
    if (!('counter' in field.dataset)) return;

    const max     = parseInt(field.maxLength);
    const counter = document.createElement('small');
    counter.className    = 'hx-char-counter';
    counter.style.display = 'none';
    field.parentNode.insertBefore(counter, field.nextSibling);

    const update = () => {
      const len = field.value.length;
      counter.textContent   = `${len} / ${max}`;
      counter.style.display = len > 0 ? 'block' : 'none';
      counter.className = 'hx-char-counter' +
        (len >= max ? ' hx-counter-danger' : len >= max * 0.8 ? ' hx-counter-warn' : '');
      field.classList.toggle('hx-input-danger', len > max);
    };

    field.addEventListener('input', update);
    field.addEventListener('focus', () => { counter.style.display = 'block'; update(); });
    field.addEventListener('blur',  () => { if (!field.value.length) counter.style.display = 'none'; });
  });
}

function initInlineValidation() {
  document.querySelectorAll('form').forEach(form => {
    form.setAttribute('novalidate', '');
    let submitted = false;

    form.addEventListener('submit', e => {
      submitted = true;
      const errors = validateForm(form);
      if (errors.length) {
        e.preventDefault();
        errors[0].field.focus();
        errors[0].field.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    });

    form.querySelectorAll('[required], [maxlength]').forEach(field => {
      field.addEventListener('blur', () => { if (submitted) validateField(field); });
    });
  });
}

function validateField(field) {
  clearError(field);
  const val = field.value.trim();
  const max = field.maxLength > 0 ? field.maxLength : 0;

  if (field.required && !val) {
    showError(field, 'Este campo é obrigatório.');
    return false;
  }
  if (max && val.length > max) {
    showError(field, `Máximo ${max} caracteres (tens ${val.length}).`);
    return false;
  }
  return true;
}

function validateForm(form) {
  const errors = [];
  form.querySelectorAll('[required], [maxlength]').forEach(field => {
    if (!validateField(field)) errors.push({ field });
  });
  return errors;
}

function showError(field, msg) {
  field.classList.add('hx-input-danger');
  let err = field.parentNode.querySelector('.hx-field-error');
  if (!err) {
    err = document.createElement('small');
    err.className = 'hx-field-error';
    field.parentNode.appendChild(err);
  }
  err.textContent = msg;
}

function clearError(field) {
  field.classList.remove('hx-input-danger');
  field.parentNode.querySelector('.hx-field-error')?.remove();
}

// Padrão "Outro" — qualquer select com data-outro="id-do-div" mostra/esconde esse div
function initOutroSelects() {
  document.querySelectorAll('select[data-outro]').forEach(sel => {
    const wrap = document.getElementById(sel.dataset.outro);
    if (!wrap) return;
    const check = () => {
      const isOutro = sel.value === 'Outro';
      wrap.style.display = isOutro ? 'block' : 'none';
      const input = wrap.querySelector('input, textarea');
      if (input) input.toggleAttribute('required', isOutro);
    };
    sel.addEventListener('change', check);
    check(); // estado inicial ao carregar a página
  });
}

document.addEventListener('DOMContentLoaded', () => {
  initCharCounters();
  initInlineValidation();
  initOutroSelects();
});
