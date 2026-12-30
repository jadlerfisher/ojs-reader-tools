(() => {
  function placeMenu() {
    const side = document.getElementById('ism-side');
    const page = side?.closest('.page_article');
    const menu = document.getElementById('ism-contents');
    if (!page || !menu || page.closest('.ism-layout')) return;
    const layout = document.createElement('div');
    layout.className = 'ism-layout';
    page.before(layout);
    layout.append(side, page);
    const turn = document.getElementById('ism-turn');
    if (turn) page.append(turn);
    const current = menu.querySelector('[aria-current="page"]');
    const list = menu.querySelector('.ism-contents-body');
    function showCurrent() {
      if (!current || !list || !menu.open) return;
      const top = current.getBoundingClientRect().top - list.getBoundingClientRect().top;
      if (top < 0 || top + current.offsetHeight > list.clientHeight) {
        list.scrollTop += top - (list.clientHeight - current.offsetHeight) / 2;
      }
    }
    menu.addEventListener('toggle', showCurrent);
    let wide;
    function resize() {
      const next = layout.clientWidth >= 760;
      if (wide === next) return;
      wide = next;
      layout.classList.toggle('ism-wide', wide);
      menu.open = wide && !side.querySelector('#pd-discussion[open]');
      showCurrent();
    }
    resize();
    if ('ResizeObserver' in window) new ResizeObserver(resize).observe(layout);
    else window.addEventListener('resize', resize);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', placeMenu, {once:true});
  else placeMenu();
})();
