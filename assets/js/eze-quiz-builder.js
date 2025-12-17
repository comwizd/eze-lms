// assets/js/eze-quiz-builder.js
(function(){
  'use strict';

  function qs(s, ctx){ return (ctx||document).querySelector(s); }
  function qsa(s, ctx){ return Array.from((ctx||document).querySelectorAll(s)); }
  function el(tag, attrs, html){
    var n = document.createElement(tag);
    attrs = attrs || {};
    Object.keys(attrs).forEach(function(k){
      if(k === 'class') n.className = attrs[k];
      else if(k === 'dataset'){
        Object.keys(attrs.dataset).forEach(function(dk){ n.dataset[dk] = attrs.dataset[dk]; });
      } else n.setAttribute(k, attrs[k]);
    });
    if(html !== undefined) n.innerHTML = html;
    return n;
  }

  var TYPE_OPTIONS = [
    { value: 'tf', label: 'True or False' },
    { value: 'single', label: 'Single Choice' },
    { value: 'multi', label: 'Multiple Choice' }
  ];

  function typeLabel(v){
    var f = TYPE_OPTIONS.find(function(x){ return x.value === v; });
    return f ? f.label : 'Single Choice';
  }

  function uid(){
    return 'u' + Math.random().toString(16).slice(2) + Date.now().toString(16);
  }

  function wpEditorAvailable(){
    return window.wp && wp.editor && typeof wp.editor.initialize === 'function';
  }

  function initEditor(textareaId, content){
    var ta = document.getElementById(textareaId);
    if(!ta) return;

    ta.value = content || '';

    if(!wpEditorAvailable()) return;

    // Avoid double-initialize
    try {
      if (wp.editor.getDefaultSettings) {
        // if already exists, remove it first
        try { wp.editor.remove(textareaId); } catch(e){}
      }
      wp.editor.initialize(textareaId, {
        tinymce: { height: 120, menubar: false, toolbar1: 'formatselect,bold,italic,underline,bullist,numlist,link,unlink,removeformat', toolbar2: '' },
        quicktags: true,
        mediaButtons: true
      });
    } catch(e){}
  }

  function getEditorContent(textareaId){
    if(window.tinymce && tinymce.get(textareaId)){
      return tinymce.get(textareaId).getContent();
    }
    var ta = document.getElementById(textareaId);
    return ta ? ta.value : '';
  }

  function removeEditor(textareaId){
    try {
      if(window.tinymce && tinymce.get(textareaId)) tinymce.get(textareaId).remove();
    } catch(e){}
    try {
      if(wpEditorAvailable()) wp.editor.remove(textareaId);
    } catch(e){}
  }

  function mount(root){
    var data = [];
    try { data = JSON.parse(root.dataset.existing || '[]'); } catch(e){ data = []; }
    if(!Array.isArray(data)) data = [];

    // attach stable uids for UI
    data.forEach(function(q){
      if(!q || typeof q !== 'object') return;
      if(!q._uid) q._uid = uid();
      if(!q.type) q.type = 'single';
      if(!('points' in q)) q.points = 1;
      if(!q.options) q.options = (q.type === 'tf') ? ['True','False'] : ['Option 1','Option 2'];
      if(q.type === 'multi' && !Array.isArray(q.correct)) q.correct = [];
      if(q.type !== 'multi' && !q.correct) q.correct = (q.type === 'tf') ? 'True' : (q.options[0] || '');
    });

    var hidden = document.getElementById('eze_quiz_data');
    var postForm = document.getElementById('post');

    var wrap = el('div', { class: 'eze-admin-wrap' });
    var controls = el('div', { class: 'eze-top-controls' });
    
    
    var tip = el('div', { class:'eze-tip' }, 'Changes auto-save into the hidden field. Publishing/updating will persist them.');

    
    
    controls.appendChild(tip);

    var list = el('div', { class: 'eze-quiz-list' });

    var topControls = el('div', { class: 'eze-top-controls' });
    
    topControls.appendChild(tip);
    
    var bottomControls = el('div', { class: 'eze-top-controls' });
    
    wrap.appendChild(topControls);
    wrap.appendChild(list);
    wrap.appendChild(bottomControls);

    root.innerHTML = '';
    root.appendChild(wrap);

    function stripForSave(){
      return data.map(function(q){
        return {
          type: q.type || 'single',
          question: q.question || '',
          options: Array.isArray(q.options) ? q.options.slice() : [],
          correct: q.type === 'multi' ? (Array.isArray(q.correct) ? q.correct.slice() : []) : (q.correct || ''),
          hint: q.hint || '',
          explanation: q.explanation || '',
          points: (q.points === undefined ? 1 : Number(q.points))
        };
      });
    }

    function syncHidden(){
      if(!hidden) return;
      hidden.value = JSON.stringify(stripForSave());
    }

    function syncFromEditors(){
      // pull content from TinyMCE into objects
      data.forEach(function(q){
        var idQ = 'eze_q_' + q._uid + '_question';
        var idH = 'eze_q_' + q._uid + '_hint';
        var idE = 'eze_q_' + q._uid + '_explanation';
        q.question = getEditorContent(idQ);
        q.hint = getEditorContent(idH);
        q.explanation = getEditorContent(idE);
      });
    }

    function ensureTFDefaults(q){
      q.options = ['True','False'];
      if(q.correct !== 'True' && q.correct !== 'False') q.correct = 'True';
    }

    // Drag reorder
    var dragUid = null;

    function render(){
      // Destroy editors for removed/moved nodes before re-render
      qsa('textarea[id^="eze_q_"]', list).forEach(function(t){
        removeEditor(t.id);
      });

      list.innerHTML = '';

      data.forEach(function(q, idx){
        var card = el('div', { class:'eze-card', dataset:{ uid: q._uid } });

        var header = el('div', { class:'eze-card-header' });
        var drag = el('span', { class:'eze-drag-handle', title:'Drag to reorder', draggable:'true' }, '☰');

        drag.addEventListener('dragstart', function(e){
          dragUid = q._uid;
          e.dataTransfer.effectAllowed = 'move';
        });

        header.addEventListener('dragover', function(e){
          e.preventDefault();
          e.dataTransfer.dropEffect = 'move';
        });

        header.addEventListener('drop', function(e){
          e.preventDefault();
          if(!dragUid || dragUid === q._uid) return;

          var from = data.findIndex(function(x){ return x._uid === dragUid; });
          var to = data.findIndex(function(x){ return x._uid === q._uid; });
          if(from === -1 || to === -1) return;

          // sync editors before reordering
          syncFromEditors();

          var moved = data.splice(from, 1)[0];
          data.splice(to, 0, moved);

          dragUid = null;
          render();
          syncHidden();
        });

        var titleText = (q.question || '').replace(/<[^>]+>/g,'').trim();
        if(!titleText) titleText = 'New question';
        var title = el('div', { class:'eze-title' }, titleText);

        var badge = el('span', { class:'eze-badge' }, typeLabel(q.type));
        var actions = el('div', { class:'eze-actions' });
        var delBtn = el('button', { type:'button', class:'button' }, 'Remove');
        var toggle = el('span', { class:'eze-toggle' }, '▾');

        actions.appendChild(delBtn);
        actions.appendChild(toggle);

        header.appendChild(drag);
        header.appendChild(title);
        header.appendChild(badge);
        header.appendChild(actions);

        var body = el('div', { class:'eze-card-body' });
        var cols = el('div', { class:'eze-cols' });

        var left = el('div', {});
        var right = el('div', {});

        // Type selector row
        var typeRow = el('div', { class:'eze-inline eze-field' });
        var typeLabelEl = el('label', {}, 'Question Type');
        var typeSel = el('select', { class:'eze-q-type' });

        TYPE_OPTIONS.forEach(function(opt){
          var o = el('option', { value: opt.value }, opt.label);
          if(q.type === opt.value) o.selected = true;
          typeSel.appendChild(o);
        });

        typeSel.addEventListener('change', function(){
          syncFromEditors();
          q.type = typeSel.value;

          if(q.type === 'tf'){
            ensureTFDefaults(q);
          } else {
            if(!Array.isArray(q.options) || q.options.length < 2) q.options = ['Option 1','Option 2'];
            if(q.type === 'multi'){
              if(!Array.isArray(q.correct)) q.correct = [];
              // Remove values not in options
              q.correct = q.correct.filter(function(v){ return q.options.indexOf(v) !== -1; });
            } else {
              if(q.options.indexOf(q.correct) === -1) q.correct = q.options[0] || '';
            }
          }
          render();
          syncHidden();
        });

        typeRow.appendChild(typeLabelEl);
        typeRow.appendChild(typeSel);

        // Question editor
        left.appendChild(typeRow);
        left.appendChild(el('div', { class:'eze-section-title' }, 'Description'));

        var qTaId = 'eze_q_' + q._uid + '_question';
        var qTa = el('textarea', { id: qTaId });
        left.appendChild(qTa);

        // Answers / TF config
        left.appendChild(el('div', { class:'eze-section-title' }, 'Config Your Answer'));

        var answersWrap = el('div', { class:'eze-answers' });
        answersWrap.appendChild(el('div', { class:'eze-answers-head' }, '<div>Answers</div><div style="text-align:right;">Corrects</div>'));

        if(q.type === 'tf'){
          ensureTFDefaults(q);

          ['True','False'].forEach(function(val){
            var row = el('div', { class:'eze-answers-row' });
            var leftCell = el('div', { class:'eze-ans-left' });
            leftCell.appendChild(el('span', {}, val));
            var rightCell = el('div', { class:'eze-ans-right' });

            var r = el('input', { type:'radio', name:'eze_correct_' + q._uid });
            r.checked = (q.correct === val);
            r.addEventListener('change', function(){
              if(r.checked) q.correct = val;
              syncHidden();
            });

            rightCell.appendChild(r);
            row.appendChild(leftCell);
            row.appendChild(rightCell);
            answersWrap.appendChild(row);
          });

        } else {
          if(!Array.isArray(q.options)) q.options = ['Option 1','Option 2'];

          q.options.forEach(function(opt, oidx){
            var row = el('div', { class:'eze-answers-row' });
            var leftCell = el('div', { class:'eze-ans-left' });

            var handle = el('span', { class:'eze-small' }, '⋮⋮');
            var inp = el('input', { type:'text', value: opt });

            inp.addEventListener('input', function(){
              // keep correct mapping stable if option text changes
              var old = q.options[oidx];
              q.options[oidx] = inp.value;

              if(q.type === 'multi' && Array.isArray(q.correct)){
                q.correct = q.correct.map(function(v){ return v === old ? inp.value : v; });
              } else {
                if(q.correct === old) q.correct = inp.value;
              }
              syncHidden();
            });

            leftCell.appendChild(handle);
            leftCell.appendChild(inp);

            var rightCell = el('div', { class:'eze-ans-right' });

            var correctCtrl;
            if(q.type === 'single'){
              correctCtrl = el('input', { type:'radio', name:'eze_correct_' + q._uid });
              correctCtrl.checked = (q.correct === opt);
              correctCtrl.addEventListener('change', function(){
                if(correctCtrl.checked) q.correct = q.options[oidx];
                syncHidden();
              });
            } else {
              // multi
              if(!Array.isArray(q.correct)) q.correct = [];
              correctCtrl = el('input', { type:'checkbox' });
              correctCtrl.checked = q.correct.indexOf(opt) !== -1;
              correctCtrl.addEventListener('change', function(){
                var v = q.options[oidx];
                if(correctCtrl.checked){
                  if(q.correct.indexOf(v) === -1) q.correct.push(v);
                } else {
                  q.correct = q.correct.filter(function(x){ return x !== v; });
                }
                syncHidden();
              });
            }

            var delOpt = el('button', { type:'button', class:'button' }, 'X');
            delOpt.addEventListener('click', function(){
              var removed = q.options[oidx];
              q.options.splice(oidx, 1);
              if(q.type === 'multi' && Array.isArray(q.correct)){
                q.correct = q.correct.filter(function(v){ return v !== removed; });
              } else {
                if(q.correct === removed) q.correct = q.options[0] || '';
              }
              render();
              syncHidden();
            });

            rightCell.appendChild(correctCtrl);
            rightCell.appendChild(delOpt);

            row.appendChild(leftCell);
            row.appendChild(rightCell);
            answersWrap.appendChild(row);
          });

          var addOptRow = el('div', { style:'padding:8px 10px;' });
          var addOptBtn = el('button', { type:'button', class:'button button-primary' }, 'Add Option');
          addOptBtn.addEventListener('click', function(){
            q.options.push('New option');
            if(q.type === 'single' && !q.correct) q.correct = q.options[0];
            render();
            syncHidden();
          });
          addOptRow.appendChild(addOptBtn);
          answersWrap.appendChild(addOptRow);
        }

        left.appendChild(answersWrap);

        // Right column fields (points/hint/explanation)
        var ptsField = el('div', { class:'eze-field' });
        ptsField.appendChild(el('label', {}, 'Points'));
        var pts = el('input', { type:'number', min:'0', value: (q.points === undefined ? 1 : q.points) });
        pts.addEventListener('input', function(){
          q.points = Number(pts.value || 0);
          syncHidden();
        });
        ptsField.appendChild(pts);
        right.appendChild(ptsField);

        right.appendChild(el('div', { class:'eze-field' }, '<label>Hint</label>'));
        var hintId = 'eze_q_' + q._uid + '_hint';
        right.appendChild(el('textarea', { id: hintId }));

        right.appendChild(el('div', { class:'eze-field' }, '<label>Explanation</label>'));
        var expId = 'eze_q_' + q._uid + '_explanation';
        right.appendChild(el('textarea', { id: expId }));

        cols.appendChild(left);
        cols.appendChild(right);
        body.appendChild(cols);

        card.appendChild(header);
        card.appendChild(body);
        list.appendChild(card);

        // Open/close
        header.addEventListener('click', function(e){
          // Don’t toggle when clicking buttons or inputs
          var t = e.target;
          if(t && (t.tagName === 'BUTTON' || t.tagName === 'INPUT' || t.tagName === 'SELECT' || t.closest('button'))) return;

          card.classList.toggle('open');
          // Initialize editors when opened (first time) or ensure they exist
          if(card.classList.contains('open')){
            initEditor(qTaId, q.question || '');
            initEditor(hintId, q.hint || '');
            initEditor(expId, q.explanation || '');

            // keep title updated on close/open
            setTimeout(function(){
              var s = (getEditorContent(qTaId) || '').replace(/<[^>]+>/g,'').trim();
              title.innerHTML = s || 'New question';
            }, 50);
          }
        });

        // Remove
        delBtn.addEventListener('click', function(){
          // sync editors before removal
          syncFromEditors();
          // remove editors for this question
          removeEditor(qTaId);
          removeEditor(hintId);
          removeEditor(expId);

          data = data.filter(function(x){ return x._uid !== q._uid; });
          render();
          syncHidden();
        });

        // Initialize title immediately
        title.innerHTML = titleText;
      });

      list.appendChild(renderAddRow());
      
      // Sync at end
      syncHidden();
    }
    
    function renderAddRow() {
      var row = el('div', { class: 'eze-card' });
    
      var header = el('div', { class: 'eze-card-header' });
    
      var input = el('input', {
        type: 'text',
        placeholder: 'Create a new question',
        class: 'regular-text',
        style: 'flex:1;'
      });
    
      var select = el('select', {});
      [
        {v:'tf',l:'True or False'},
        {v:'single',l:'Single Choice'},
        {v:'multi',l:'Multiple Choice'}
      ].forEach(function(o){
        var opt = el('option',{value:o.v},o.l);
        select.appendChild(opt);
      });
    
      var btn = el('button', {
        type:'button',
        class:'button button-primary'
      }, 'Add Question');
    
      header.appendChild(input);
      header.appendChild(select);
      header.appendChild(btn);
    
      row.appendChild(header);
    
      btn.addEventListener('click', function(){
        var title = input.value.trim();
        if(!title){
          input.focus();
          return;
        }
    
        var type = select.value;
    
        var q = {
          _uid: uid(),
          type: type,
          question: title,
          hint: '',
          explanation: '',
          points: 1
        };
    
        if(type === 'tf'){
          q.options = ['True','False'];
          q.correct = 'True';
        } else {
          q.options = ['First option','Second option','Third option'];
          q.correct = (type === 'multi') ? [] : 'First option';
        }
    
        data.push(q);
        render();
        syncHidden();
    
        input.value = '';
        select.value = 'single';
    
        setTimeout(function(){
          var card = document.querySelector('.eze-card[data-uid="'+q._uid+'"]');
          if(card){
            card.classList.add('open');
            initEditor('eze_q_' + q._uid + '_question', q.question);
            initEditor('eze_q_' + q._uid + '_hint', q.hint);
            initEditor('eze_q_' + q._uid + '_explanation', q.explanation);
          }
        }, 0);
      });
    
      return row;
    }


    


   

    if(postForm){
      postForm.addEventListener('submit', function(){
        syncFromEditors();
        syncHidden();
      });
    }

    render();
  }

  document.addEventListener('DOMContentLoaded', function(){
    var root = document.getElementById('eze-quiz-builder-app');
    if(root) mount(root);
  });
})();
