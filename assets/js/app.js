(() => {
  const sidebar = document.getElementById('sidebar');
  document.querySelectorAll('[data-sidebar-toggle]').forEach(button => {
    button.addEventListener('click', () => sidebar && sidebar.classList.toggle('open'));
  });
  document.addEventListener('click', event => {
    const button = event.target.closest('[data-mark-all]');
    if (button) {
      const status = button.dataset.markAll;
      document.querySelectorAll('input[type="radio"][value="' + status + '"]').forEach(input => {
        input.checked = true;
        input.dispatchEvent(new Event('change', { bubbles: true }));
      });
    }
  });
  document.querySelectorAll('[data-confirm]').forEach(form => {
    form.addEventListener('submit', event => {
      if (!window.confirm(form.dataset.confirm || 'Continue?')) event.preventDefault();
    });
  });
  document.querySelectorAll('.attendance-option input').forEach(input => {
    input.addEventListener('change', () => {
      const group = input.closest('.attendance-options');
      if (!group) return;
      group.querySelectorAll('.attendance-option').forEach(option => option.classList.remove('selected', 'present', 'absent', 'late', 'unmarked'));
      const label = input.closest('.attendance-option');
      label.classList.add('selected');
      label.classList.add(input.value || 'unmarked');
    });
  });
})();