(function(){
  function byId(id){ return document.getElementById(id); }
  // Both targets live inside fixed, mix-blend-mode text blocks: only touch the DOM when
  // the label actually changes, so an unchanged hover never invalidates the blended box.
  function setLabel(id, text){
    var el = byId(id); text = text || '';
    if (el && el.innerHTML !== text) { el.innerHTML = text; }
  }
  // On a single work the header line is the work's title. While a related
  // thumbnail is hovered, everything after the site crumb (.site-title-entry,
  // rendered by library/page-title/) gives way to that thumbnail's label, and
  // comes back on leave. Only while the label target is displayed (from the sm
  // breakpoint up): below it the span is hidden, and a touch tap, which fires
  // mouseenter, would otherwise blank the title.
  function entrySpan(){ return document.querySelector('#site-header .site-title-entry'); }
  function labelShown(){ var el = byId('over-text'); return !!el && getComputedStyle(el).display !== 'none'; }
  window.showText = function(text){
    var entry = entrySpan();
    if (entry && labelShown()) { entry.hidden = true; }
    setLabel('over-text', text);
  };
  window.hide = function(){
    setLabel('over-text', '');
    var entry = entrySpan();
    if (entry) { entry.hidden = false; }
  };

  window.showYear = function(text){ setLabel('over-text-year-published', text); };
  window.hideYear = function(){ setLabel('over-text-year-published', ''); };

  // The hover label, for the mouse and the keyboard alike: the figures carry
  // data-label / data-year. One delegated pair of listeners each (mouseover/mouseout
  // and focusin/focusout bubble, unlike mouseenter/focus), acting only when the
  // pointer or focus crosses into or out of a figure, not on every child (link,
  // container, img/video), so the fixed header blocks are not rewritten in between.
  // No inline handlers: this file loads in the footer, and a hover before it ran
  // used to call a function that did not exist yet ("showText is not defined").
  function figureOf(target){
    return target && target.closest ? target.closest('figure[data-label]') : null;
  }
  function showFigure(fig){ window.showText(fig.dataset.label); window.showYear(fig.dataset.year || ''); }
  function hideFigure(){ window.hide(); window.hideYear(); }
  function bindLabel(){
    document.addEventListener('mouseover', function(e){
      var fig = figureOf(e.target);
      if (fig && fig !== figureOf(e.relatedTarget)) { showFigure(fig); }
    });
    document.addEventListener('mouseout', function(e){
      var fig = figureOf(e.target);
      if (fig && fig !== figureOf(e.relatedTarget)) { hideFigure(); }
    });
    document.addEventListener('focusin', function(e){
      var fig = figureOf(e.target);
      if (fig) { showFigure(fig); }
    });
    document.addEventListener('focusout', function(e){
      if (figureOf(e.target)) { hideFigure(); }
    });
  }

  // A page restored from the back/forward cache may still show a label whose
  // mouseleave never fired.
  function bindPageShow(){
    window.addEventListener('pageshow', function(){ window.hide(); window.hideYear(); });
  }

  function init(){ bindLabel(); bindPageShow(); }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
