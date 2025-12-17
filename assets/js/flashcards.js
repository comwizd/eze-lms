// assets/js/flashcards.js (updated)
(function(){
    'use strict';
    function qs(s,ctx){ return (ctx||document).querySelector(s); }
    function qsa(s,ctx){ return Array.from((ctx||document).querySelectorAll(s)); }
    function create(t,a,html){ var e=document.createElement(t); a=a||{}; for(var k in a){ if(k==='class') e.className=a[k]; else e.setAttribute(k,a[k]); } if(html) e.innerHTML=html; return e; }

    function Deck(root){
        this.root = root;
        this.deckId = root.dataset.deckId || 0;
        this.cards = [];
        var raw = root.getAttribute('data-cards') || '[]';
        try { this.cards = JSON.parse(raw); } catch(e){ this.cards = []; }
        this.shuffle = root.dataset.shuffle === '1';
        this.index = 0;
        this.progress = {}; // id -> { viewed: n }
        if(this.shuffle) this.shuffleCards();
        this.render();
        this.syncProgressFromServer();
    }

    Deck.prototype.shuffleCards = function(){
        for(var i=this.cards.length-1;i>0;i--){ var j=Math.floor(Math.random()*(i+1)); var t=this.cards[i]; this.cards[i]=this.cards[j]; this.cards[j]=t; }
    };

    Deck.prototype.render = function(){
        var self=this;
        this.root.innerHTML = '';
        var container = create('div',{class:'eze-deck'});
        var cardView = create('div',{class:'eze-deck-card'});
        container.appendChild(cardView);

        var controls = create('div',{class:'eze-deck-controls'});
        var prev = create('button',{class:'button'},'Prev'), flip = create('button',{class:'button'},'Flip'), next = create('button',{class:'button'},'Next');
        controls.appendChild(prev); controls.appendChild(flip); controls.appendChild(next);
        container.appendChild(controls);

        var progress = create('div',{class:'eze-deck-progress'});
        container.appendChild(progress);

        this.root.appendChild(container);
        this.cardView = cardView;
        this.progressEl = progress;

        prev.addEventListener('click', function(){ self.prev(); });
        next.addEventListener('click', function(){ self.next(); });
        flip.addEventListener('click', function(){ self.toggleFlip(); });

        // touch swipe
        var startX = null;
        cardView.addEventListener('touchstart', function(e){ startX = e.changedTouches[0].screenX; });
        cardView.addEventListener('touchend', function(e){ if(startX===null) return; var d = e.changedTouches[0].screenX - startX; if(d>40) self.prev(); if(d<-40) self.next(); startX=null; });

        this.show(this.index);
    };

    Deck.prototype.show = function(i){
        var card = this.cards[i];
        if(!card) return;
        this.cardView.innerHTML = '';
        // front
        var front = create('div',{class:'eze-card-front'});
        front.innerHTML = card.front || '';
        if(card.image) front.innerHTML += '<div class="eze-card-img"><img src="'+card.image+'" style="max-width:100%"/></div>';

        var back = create('div',{class:'eze-card-back', style:'display:none;'});
        back.innerHTML = card.back || '';
        if(card.audio) back.innerHTML += '<div class="eze-card-audio"><audio controls src="'+card.audio+'"></audio></div>';

        this.cardView.appendChild(front);
        this.cardView.appendChild(back);

        // track viewed
        if(card.id){
            this.progress[card.id] = this.progress[card.id] || { viewed:0 };
            this.progress[card.id].viewed++;
            this.syncProgressToServer(card.id, this.progress[card.id]);
        }
        this.updateProgress();

        // if last card and viewed and not yet marked complete, mark complete when user advances past it
    };

    Deck.prototype.toggleFlip = function(){ var f = qs('.eze-card-front', this.cardView), b = qs('.eze-card-back', this.cardView); if(!f||!b) return; if(f.style.display!=='none'){ f.style.display='none'; b.style.display=''; } else { f.style.display=''; b.style.display='none'; } };

    Deck.prototype.next = function(){
        if(this.index < this.cards.length -1){
            this.index++;
            this.show(this.index);
        } else {
            // reached the end -> mark complete
            this.markComplete();
            // optionally cycle back to start
            this.index = 0;
            this.show(this.index);
        }
    };

    Deck.prototype.prev = function(){ if(this.index>0) this.index--; else this.index = this.cards.length-1; this.show(this.index); };

    Deck.prototype.updateProgress = function(){
        var seen = 0;
        for(var i=0;i<this.cards.length;i++){
            var id=this.cards[i].id;
            if(id && this.progress[id] && this.progress[id].viewed>0) seen++;
        }
        this.progressEl.innerHTML = 'Progress: ' + seen + '/' + this.cards.length;
    };

    Deck.prototype.syncProgressFromServer = function(){
        var self=this;
        if(!this.deckId) return;
        fetch('/wp-json/eze-lms/v1/flashcard/progress?course=0&deck=' + this.deckId, { credentials:'same-origin' })
            .then(function(r){ return r.json(); })
            .then(function(json){ if(json && json.progress) self.progress = json.progress || {}; self.updateProgress(); })
            .catch(function(){});
    };

    Deck.prototype.syncProgressToServer = function(cardId, data){
        var self=this;
        if(!this.deckId) return;
        fetch('/wp-json/eze-lms/v1/flashcard/progress', {
            method:'POST',
            credentials:'same-origin',
            headers:{ 'Content-Type':'application/json', 'X-WP-Nonce': (window.EZE_FLASHCARD_NONCE || '') },
            body: JSON.stringify({ deck: this.deckId, card_id: cardId, data: data })
        }).then(function(r){ return r.json(); }).catch(function(){});
    };

    Deck.prototype.markComplete = function(){
        var self=this;
        if(!this.deckId) return;
        fetch('/wp-json/eze-lms/v1/flashcard/progress', {
            method:'POST',
            credentials:'same-origin',
            headers:{ 'Content-Type':'application/json', 'X-WP-Nonce': (window.EZE_FLASHCARD_NONCE || '') },
            body: JSON.stringify({ deck: this.deckId, complete: true })
        }).then(function(r){ return r.json(); }).then(function(){ /* completed */ }).catch(function(){});
    };

    document.addEventListener('DOMContentLoaded', function(){
        var roots = qsa('.eze-deck-player');
        roots.forEach(function(r){ new Deck(r); });
    });
})();
