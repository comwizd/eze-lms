document.addEventListener('DOMContentLoaded', () => {

  document.querySelectorAll('.eze-curriculum-item.eze-clickable')
    .forEach(item => {

      item.addEventListener('click', () => {
        const url = item.dataset.url;
        if (url) {
          window.location.href = url;
        }
      });

    });

});


document.addEventListener('DOMContentLoaded', () => {
  const tabs = document.querySelectorAll('.eze-tab');
  const panels = document.querySelectorAll('.eze-tab-panel');
  const mobileSelect = document.querySelector('.eze-tabs-mobile');

  if (!panels.length) return;

  function activateTab(tabName) {
    // Tabs
    tabs.forEach(tab => {
      tab.classList.toggle('active', tab.dataset.tab === tabName);
    });

    // Panels
    panels.forEach(panel => {
      panel.classList.toggle('active', panel.id === 'tab-' + tabName);
    });

    // Sync mobile select
    if (mobileSelect) {
      mobileSelect.value = tabName;
    }
  }

  // Desktop clicks
  tabs.forEach(tab => {
    tab.addEventListener('click', () => {
      activateTab(tab.dataset.tab);
    });
  });

  // Mobile select change
  if (mobileSelect) {
    mobileSelect.addEventListener('change', e => {
      activateTab(e.target.value);
    });
  }
});