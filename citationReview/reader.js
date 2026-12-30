(() => {
  function init() {
    const box = document.querySelector('#cr-cited-by');
    if (!box) return;
    const page = box.closest('.page_article');
    const inline = page?.querySelector('.inline_html_galley');
    if (inline) inline.before(box);
    else page?.querySelector('.obj_article_details .main_entry')?.prepend(box);
    function reveal() {
      if (location.hash === '#cr-cited-by') {
        box.open = true;
        box.scrollIntoView({block:'nearest'});
      }
    }
    reveal();
    window.addEventListener('hashchange', reveal);
    box.addEventListener('keydown', event => {
      if (event.key === 'Escape') {
        box.open = false;
        box.querySelector('summary').focus();
      }
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, {once:true});
  else init();
})();
