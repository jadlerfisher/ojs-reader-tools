(() => {
  const journal = document.currentScript?.dataset.journal;
  if (!journal || window.ojsAppearanceLoaded) return;
  window.ojsAppearanceLoaded = true;
  const labels = JSON.parse(document.currentScript.dataset.labels);
  const key = 'ojs.appearance.' + journal;
  const system = matchMedia('(prefers-color-scheme: dark)');
  const root = document.documentElement;
  let style = 'system', size = 'normal', modeControl, sizeControl;
  const read = () => {
    try {
      const prefs = JSON.parse(localStorage.getItem(key)) || {};
      style = ['light','dark'].includes(prefs.style) ? prefs.style : 'system';
      size = ['large','larger'].includes(prefs.size) ? prefs.size : 'normal';
    } catch { /* Storage is optional. */ }
  };
  const apply = () => {
    root.dataset.readingMode = style === 'system' ? (system.matches ? 'dark' : 'light') : style;
    root.dataset.readingSize = size;
    if (modeControl) modeControl.value = style;
    if (sizeControl) sizeControl.value = size;
  };
  const save = () => {
    style = modeControl.value;
    size = sizeControl.value;
    apply();
    try { localStorage.setItem(key, JSON.stringify({style, size})); } catch { /* Page only. */ }
  };
  const selector = (label, options) => {
    const field = document.createElement('label');
    field.textContent = label + ' ';
    const control = document.createElement('select');
    for (const [value,text] of Object.entries(options)) control.add(new Option(text,value));
    control.addEventListener('change',save);
    field.append(control);
    document.getElementById('reading-appearance').append(field);
    return control;
  };
  read();
  apply();
  const start = () => {
    const target = document.querySelector('.pkp_structure_main, main, [role="main"]');
    if (!target || document.getElementById('reading-appearance')) return;
    const row = document.createElement('div');
    row.id = 'reading-appearance';
    row.setAttribute('role','group');
    row.setAttribute('aria-label',labels[0]);
    target.prepend(row);
    modeControl = selector(labels[1],{system:labels[2],light:labels[3],dark:labels[4]});
    sizeControl = selector(labels[5],{normal:labels[6],large:labels[7],larger:labels[8]});
    apply();
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',start,{once:true});
  else start();
  system.addEventListener?.('change',apply);
  window.addEventListener('storage',e=>{ if (e.key === key || e.key === null) { read(); apply(); } });
  window.addEventListener('pageshow',e=>{ if (e.persisted) { read(); apply(); } });
})();
