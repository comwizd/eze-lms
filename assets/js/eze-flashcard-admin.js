// assets/js/eze-flashcard-admin.js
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

    try { wp.editor.remove(textareaId); } catch(e){}
    try {
      wp.editor.initialize(textareaId, {
        tinymce: { height: 140, menubar: false, toolbar1: 'formatselect,bold,italic,underline,bullist,numlist,link,unlink,removeformat', toolbar2: '' },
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
    var cards = [];
    try { cards = JSON.parse(root.dataset.existing || '[]'); } catch(e){ cards = []; }
    if(!Array.isArray(cards)) cards = [];

    cards.forEach(function(c){
      if(!c || typeof c !== 'object') return;
      if(!c._uid) c._uid = uid();
      if(!('image_id' in c)) c.image_id = 0;
      if(!('audio_id' in c)) c.audio_id = 0;
      if(!('front' in c)) c.front = '';
      if(!('back' in c)) c.back = '';
    });

    var hidden = document.getElementById('_eze_flashcard_cards');
    var postForm = document.getElementById('post');

    var wrap = el('div', { class:'eze-admin-wrap' });
    var controls = el('div', { class:'eze-top-controls' });
    // var addBtn = el('button', { type:'button', class:'button button-primary' }, 'Add Card');
    // var tip = el('div', { class:'eze-tip' }, 'Cards auto-sync into the hidden field. Publishing/updating will persist them.');
    // controls.appendChild(addBtn);
    // controls.appendChild(tip);

    var list = el('div', { class:'eze-flashcard-list' });
    
    var bottomControls = el('div', { class:'eze-top-controls' });
    // bottomControls.appendChild(addBtn);
    // bottomControls.appendChild(tip);

    wrap.appendChild(list);
    wrap.appendChild(bottomControls);
    
    root.innerHTML = '';
    root.appendChild(wrap);

    function stripForSave(){
      return cards.map(function(c){
        return {
          front: c.front || '',
          back: c.back || '',
          image_id: Number(c.image_id || 0),
          audio_id: Number(c.audio_id || 0)
        };
      });
    }

    function syncHidden(){
      if(!hidden) return;
      hidden.value = JSON.stringify(stripForSave());
    }

    function syncFromEditors(){
      cards.forEach(function(c){
        c.front = getEditorContent('eze_fc_' + c._uid + '_front');
        c.back  = getEditorContent('eze_fc_' + c._uid + '_back');
      });
    }

    // Drag reorder
    var dragUid = null;

    function render(){
      // cleanup editors
      qsa('textarea[id^="eze_fc_"]', list).forEach(function(t){ removeEditor(t.id); });

      list.innerHTML = '';

      cards.forEach(function(c, idx){
        var card = el('div', { class:'eze-card', dataset:{ uid: c._uid } });

        var header = el('div', { class:'eze-card-header' });
        var drag = el('span', { class:'eze-drag-handle', draggable:'true', title:'Drag to reorder' }, '☰');

        drag.addEventListener('dragstart', function(e){
          dragUid = c._uid;
          e.dataTransfer.effectAllowed = 'move';
        });

        header.addEventListener('dragover', function(e){
          e.preventDefault();
          e.dataTransfer.dropEffect = 'move';
        });

        header.addEventListener('drop', function(e){
          e.preventDefault();
          if(!dragUid || dragUid === c._uid) return;

          syncFromEditors();

          var from = cards.findIndex(function(x){ return x._uid === dragUid; });
          var to = cards.findIndex(function(x){ return x._uid === c._uid; });
          if(from === -1 || to === -1) return;

          var moved = cards.splice(from, 1)[0];
          cards.splice(to, 0, moved);
          dragUid = null;

          render();
          syncHidden();
        });

        var title = el('div', { class:'eze-title' }, 'Card ' + (idx+1));
        var actions = el('div', { class:'eze-actions' });
        var delBtn = el('button', { type:'button', class:'button' }, 'Remove');
        var toggle = el('span', { class:'eze-toggle' }, '▾' );

        actions.appendChild(delBtn);
        actions.appendChild(toggle);

        header.appendChild(drag);
        header.appendChild(title);
        header.appendChild(actions);

        var body = el('div', { class:'eze-card-body' });

        // Front editor
        body.appendChild(el('div', { class:'eze-field' }, '<label>Front</label>'));
        var frontId = 'eze_fc_' + c._uid + '_front';
        body.appendChild(el('textarea', { id: frontId }));

        // Back editor
        body.appendChild(el('div', { class:'eze-field' }, '<label>Back</label>'));
        var backId = 'eze_fc_' + c._uid + '_back';
        body.appendChild(el('textarea', { id: backId }));

        // Image
        var imgField = el('div', { class:'eze-field' });
        imgField.appendChild(el('label', {}, 'Image'));
        var imgRow = el('div', { class:'eze-inline' });
        var imgBtn = el('button', { type:'button', class:'button' }, 'Choose Image');
        var imgRemove = el('button', { type:'button', class:'button' }, 'Remove Image');
        var imgPreview = el('div', { class:'eze-media-preview eze-media-preview-img' });

        imgBtn.addEventListener('click', function(e){
          e.preventDefault();
          if(!window.wp || !wp.media) return;

          var frame = wp.media({ title:'Select Image', library:{type:'image'}, button:{text:'Select'}, multiple:false });
          frame.on('select', function(){
            var att = frame.state().get('selection').first().toJSON();
            c.image_id = att.id;
            imgPreview.innerHTML = '<img src="'+att.url+'" />';
            syncHidden();
          });
          frame.open();
        });

        imgRemove.addEventListener('click', function(){
          c.image_id = 0;
          imgPreview.innerHTML = '';
          syncHidden();
        });

        if(c.image_id && wp && wp.media){
          try {
            var a = wp.media.attachment(c.image_id).toJSON();
            if(a && a.url) imgPreview.innerHTML = '<img src="'+a.url+'" />';
          } catch(e){}
        }

        imgRow.appendChild(imgBtn);
        imgRow.appendChild(imgRemove);
        imgField.appendChild(imgRow);
        imgField.appendChild(imgPreview);
        body.appendChild(imgField);

        // Audio
        var audField = el('div', { class:'eze-field' });
        audField.appendChild(el('label', {}, 'Audio'));
        var audRow = el('div', { class:'eze-inline' });
        var audBtn = el('button', { type:'button', class:'button' }, 'Choose Audio');
        var audRemove = el('button', { type:'button', class:'button' }, 'Remove Audio');
        var audPreview = el('div', { class:'eze-media-preview eze-media-preview-audio' });

        audBtn.addEventListener('click', function(e){
          e.preventDefault();
          if(!window.wp || !wp.media) return;

          var frame = wp.media({ title:'Select Audio', library:{type:'audio'}, button:{text:'Select'}, multiple:false });
          frame.on('select', function(){
            var att = frame.state().get('selection').first().toJSON();
            c.audio_id = att.id;
            audPreview.innerHTML = '<audio controls src="'+att.url+'"></audio>';
            syncHidden();
          });
          frame.open();
        });

        audRemove.addEventListener('click', function(){
          c.audio_id = 0;
          audPreview.innerHTML = '';
          syncHidden();
        });

        if(c.audio_id && wp && wp.media){
          try {
            var b = wp.media.attachment(c.audio_id).toJSON();
            if(b && b.url) audPreview.innerHTML = '<audio controls src="'+b.url+'"></audio>';
          } catch(e){}
        }

        audRow.appendChild(audBtn);
        audRow.appendChild(audRemove);
        audField.appendChild(audRow);
        audField.appendChild(audPreview);
        body.appendChild(audField);

        card.appendChild(header);
        card.appendChild(body);
        list.appendChild(card);

        header.addEventListener('click', function(e){
          var t = e.target;
          if(t && (t.tagName === 'BUTTON' || t.tagName === 'INPUT' || t.tagName === 'SELECT' || t.closest('button'))) return;

          card.classList.toggle('open');
          if(card.classList.contains('open')){
            initEditor(frontId, c.front || '');
            initEditor(backId, c.back || '');
          }
        });

        delBtn.addEventListener('click', function(){
          syncFromEditors();
          removeEditor(frontId);
          removeEditor(backId);
          cards = cards.filter(function(x){ return x._uid !== c._uid; });
          render();
          syncHidden();
        });
      });
      list.appendChild(renderAddCardRow());
      syncHidden();
    }
    
    function renderAddCardRow() {
        console.log("create blank")
      const row = document.createElement('div');
      row.className = 'eze-card eze-add-row';
    
      const header = document.createElement('div');
      header.className = 'eze-card-header';
      header.style.display = 'flex';
      header.style.gap = '10px';
      header.style.alignItems = 'center';
    
      const input = document.createElement('input');
      input.type = 'text';
      input.className = 'regular-text';
      input.placeholder = 'Create a new card (front text)';
      input.style.flex = '1';
    
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'button button-primary';
      btn.textContent = 'Add Card';
    
      btn.addEventListener('click', function () {
        const front = input.value.trim();
        if (!front) {
          input.focus();
          return;
        }
    
        const card = {
          _uid: uid(),
          front: front,
          back: '',
          media: { front: [], back: [] } // optional future use
        };
    
        cards.push(card);
        syncHidden();
        render();
    
        input.value = '';
    
        // open and focus the new card editor
        setTimeout(function () {
          const cardEl = document.querySelector('.eze-card[data-uid="' + card._uid + '"]');
          if (cardEl) {
            cardEl.classList.add('open');
    
            // initialize rich text editors if you use TinyMCE/WP editor
            initEditor('eze_fc_' + card._uid + '_front', card.front);
            initEditor('eze_fc_' + card._uid + '_back', card.back);
          }
        }, 0);
      });
    
      header.appendChild(input);
      header.appendChild(btn);
      row.appendChild(header);
    
      return row;
    }


    // addBtn.addEventListener('click', function(){
    //   var title = window.prompt('Enter flashcard title / front text');
    //   if(!title || !title.trim()) return;
    
    //   var c = {
    //     _uid: uid(),
    //     front: title.trim(),
    //     back: '',
    //     image_id: 0,
    //     audio_id: 0
    //   };
    
    //   cards.push(c);
    //   render();
    //   syncHidden();
    
    //   setTimeout(function(){
    //     var card = document.querySelector('.eze-card[data-uid="'+c._uid+'"]');
    //     if(card){
    //       card.classList.add('open');
    //       initEditor('eze_fc_' + c._uid + '_front', c.front);
    //       initEditor('eze_fc_' + c._uid + '_back', c.back);
    //     }
    //   }, 0);
    // });


    if(postForm){
      postForm.addEventListener('submit', function(){
        syncFromEditors();
        syncHidden();
      });
    }

    render();
  }

  document.addEventListener('DOMContentLoaded', function(){
    var root = document.getElementById('eze-flashcard-builder');
    if(root) mount(root);
  });
})();
