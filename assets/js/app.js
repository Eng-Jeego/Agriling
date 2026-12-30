document.addEventListener('DOMContentLoaded', () => {
  const sidebar = document.getElementById('dashSidebar');
  const toggle = document.getElementById('sidebarToggle');
  if (sidebar && toggle) {
    toggle.addEventListener('click', () => sidebar.classList.toggle('open'));
  }

  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!confirm(form.getAttribute('data-confirm'))) {
        event.preventDefault();
      }
    });
  });

  const farmFields = document.getElementById('farmFields');
  const typeSelect = document.querySelector('select[name="user_type"]');
  if (farmFields && typeSelect) {
    const sync = () => {
      farmFields.style.display = typeSelect.value === 'farmer' ? 'block' : 'none';
    };
    typeSelect.addEventListener('change', sync);
    sync();
  }
});
