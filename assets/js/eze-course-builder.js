(function () {
  'use strict';

  /* ---------------- Helpers ---------------- */
  const qs  = (s, c=document) => c.querySelector(s);
  const qsa = (s, c=document) => Array.from(c.querySelectorAll(s));

  const el = (tag, attrs={}, html='') => {
    const n = document.createElement(tag);
    Object.entries(attrs).forEach(([k,v]) => {
      if (k === 'class') n.className = v;
      else if (k === 'dataset') Object.assign(n.dataset, v);
      else n.setAttribute(k, v);
    });
    if (html) n.innerHTML = html;
    return n;
  };

  /* ---------- Normalize Old Data ----------- */
  function normalizeCurriculum(raw) {
    if (!Array.isArray(raw)) return [];

    // Already flat
    if (raw.length && raw[0].type && raw[0].id) {
      return raw;
    }

    // Old section-based format
    const flat = [];
    raw.forEach(section => {
      if (section.items && Array.isArray(section.items)) {
        section.items.forEach(item => {
          if (item.type && item.id) {
            flat.push({
              type: item.type,
              id: item.id,
              title: item.title || ''
            });
          }
        });
      }
    });

    return flat;
  }

  document.addEventListener('DOMContentLoaded', () => {
    
    let draggedIndex = null;
  

    const root = qs('#eze-course-curriculum');
    if (!root) return;

    const listWrap   = qs('.eze-sections', root);
    const footerBtn  = qs('#eze-add-content');
    const hidden     = qs('#eze_course_curriculum_input');

    let curriculum = [];

    try {
      const existing = JSON.parse(root.dataset.existing || '[]');
      curriculum = normalizeCurriculum(existing);
    } catch {
      curriculum = [];
    }

    /* ---------------- Modal ---------------- */
    const modal       = qs('#eze-curriculum-modal');
    const modalList   = qs('.eze-modal-list', modal);
    const modalSearch = qs('#eze-modal-search', modal);
    const modalAdd    = qs('#eze-modal-add', modal);
    const modalClose  = qsa('.eze-modal-close, .eze-modal-cancel', modal);
    const tabs        = qsa('.eze-modal-tabs button', modal);

    let activeTab = 'quiz';
    let results   = [];
    let selected  = new Set();
    let debounce  = null;

    /* --------------- Render --------------- */
    function syncHidden() {
      hidden.value = JSON.stringify(curriculum);
    }

    function render() {
      listWrap.innerHTML = '';

      if (!curriculum.length) {
        listWrap.innerHTML = '<p class="eze-empty">No content added yet.</p>';
        syncHidden();
        return;
      }

      curriculum.forEach((item, index) => {
        const row = el('div', {
          class: 'eze-curriculum-row',
          draggable: 'true',
          dataset: { index }
        });

        row.innerHTML = `
          <span class="drag">☰</span>
          <span class="title">${item.title}</span>
          <span class="type">${item.type === 'quiz' ? 'Quiz' : 'Flashcards'}</span>
          <button type="button" class="button-link-delete">✕</button>
        `;
        row.addEventListener('dragstart', () => {
            draggedIndex = index;
            row.classList.add('dragging');
        });
        
        row.addEventListener('dragend', () => {
            draggedIndex = null;
            row.classList.remove('dragging');
        });
        
        row.addEventListener('dragover', e => {
            e.preventDefault();
        });
        
        row.addEventListener('drop', e => {
            e.preventDefault();
            
            const targetIndex = Number(row.dataset.index);
            
            if (
            draggedIndex === null ||
            draggedIndex === targetIndex
            ) {
                return;
            }
    
            const movedItem = curriculum.splice(draggedIndex, 1)[0];
            curriculum.splice(targetIndex, 0, movedItem);
            
            render();
        });

        qs('button', row).onclick = () => {
          curriculum.splice(index, 1);
          render();
        };

        listWrap.appendChild(row);
      });
      
        

      syncHidden();
    }

    /* --------------- Modal Logic --------------- */
    function openModal() {
      modal.classList.remove('hidden');
      document.body.classList.add('eze-modal-open');
      selected.clear();
      modalSearch.value = '';
      loadResults('');
    }

    function closeModal() {
      modal.classList.add('hidden');
      document.body.classList.remove('eze-modal-open');
      modalList.innerHTML = '';
      selected.clear();
    }

    footerBtn && footerBtn.addEventListener('click', openModal);
    modalClose.forEach(b => b.onclick = closeModal);

    tabs.forEach(btn => {
      btn.onclick = () => {
        tabs.forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        activeTab = btn.dataset.tab;
        selected.clear();
        loadResults(modalSearch.value);
      };
    });

    /* --------------- Load Results --------------- */
    function loadResults(q) {
      modalList.innerHTML = '<p class="eze-loading">Loading…</p>';

      fetch(
        EZE_LMS_REST.root +
        'eze-lms/v1/search?type=' + activeTab +
        '&q=' + encodeURIComponent(q),
        {
          credentials: 'same-origin',
          headers: { 'X-WP-Nonce': EZE_LMS_REST.nonce }
        }
      )
      .then(r => r.json())
      .then(data => {
        results = Array.isArray(data) ? data : [];
        renderResults();
      })
      .catch(() => {
        modalList.innerHTML = '<p class="eze-empty">Error loading results</p>';
      });
    }

    function renderResults() {
      modalList.innerHTML = '';

      if (!results.length) {
        modalList.innerHTML = '<p class="eze-empty">No results found</p>';
        return;
      }

      results.forEach(r => {
        const row = el('div', { class:'eze-modal-row' });
        const cb  = el('input', { type:'checkbox' });

        cb.checked = selected.has(r.id);

        cb.onchange = () => {
          cb.checked ? selected.add(r.id) : selected.delete(r.id);
          row.classList.toggle('selected', cb.checked);
        };

        row.onclick = e => {
          if (e.target.tagName !== 'INPUT') cb.click();
        };

        row.append(cb, el('span', {}, r.title));
        modalList.appendChild(row);
      });
    }

    modalSearch.oninput = () => {
      clearTimeout(debounce);
      debounce = setTimeout(() => loadResults(modalSearch.value.trim()), 300);
    };

    /* --------------- Add Selected --------------- */
    modalAdd.onclick = () => {
      if (activeTab !== 'quiz' && activeTab !== 'flashcard') return;

      results.forEach(r => {
        if (selected.has(r.id) && !curriculum.some(i => i.id === r.id)) {
          curriculum.push({
            type: activeTab,
            id: r.id,
            title: r.title
          });
        }
      });

      closeModal();
      render();
    };

    /* Init */
    render();
  });
})();
