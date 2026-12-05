/* Live preview of the new quantity on hand while an employee fills in a stock adjustment.
   Display only: the server validates and applies the change. */
(() => {
  'use strict';
  const form = document.getElementById('adjust-form');
  const out = document.getElementById('adjust-preview');
  if (!form || !out) return;
  const current = Number(form.dataset.quantity);
  const unit = form.dataset.unit;
  const signs = {'delivery': 1, 'production': -1, 'correction-add': 1, 'correction-subtract': -1};
  const fmt = n => new Intl.NumberFormat('en-US', {maximumFractionDigits: 2}).format(n);
  form.addEventListener('input', () => {
    const sign = signs[form.elements.type.value];
    const amount = form.elements.amount.value;
    if (sign && /^\d+(\.\d{1,2})?$/.test(amount) && Number(amount) > 0) {
      const next = Math.round((current + sign * Number(amount)) * 100) / 100;
      out.textContent = next < 0
        ? `Not allowed: this would take stock below zero (only ${fmt(current)} ${unit} on hand).`
        : `New quantity on hand: ${fmt(next)} ${unit}`;
    } else {
      out.textContent = `Current quantity on hand: ${fmt(current)} ${unit}`;
    }
  });
})();
