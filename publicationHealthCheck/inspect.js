// Inspect anonymous, same-origin HTML only on the manager's explicit request.
document.addEventListener('click', async event => {
  const button = event.target.closest('button[data-phc-url]');
  if (!button || button.disabled) return;
  const report = button.parentNode.querySelector('.phc-report');
  const labels = JSON.parse(button.closest('.phc').dataset.labels);
  button.disabled = true;
  report.textContent = labels[0];
  const abort = new AbortController();
  const timer = setTimeout(() => abort.abort(), 15000);
  try {
    const url = new URL(button.dataset.phcUrl, location.href);
    const options = {credentials:'omit', mode:'same-origin', redirect:'error',
      referrerPolicy:'no-referrer', cache:'no-store', signal:abort.signal};
    const response = await fetch(url,options);
    if (!response.ok || !(response.headers.get('content-type') || '').includes('text/html')) {
      throw new Error('No public page');
    }
    // Template contents remain inert. Never insert a public page into the dashboard.
    const frame = document.createElement('template');
    frame.innerHTML = (await response.text()).split(/<\/head\s*>/i,1)[0];
    const meta = name => Array.from(frame.content.querySelectorAll('meta[name="'+name+'"]'))
      .map(n=>n.content.trim()).filter(Boolean);
    const errors = [];
    for (const key of ['citation_title','citation_author','citation_publication_date','citation_journal_title']) {
      if (!meta(key).length) errors.push(labels[1]+' '+key);
    }
    if (meta('citation_title').length>1) errors.push(labels[2]);
    if (button.dataset.phcDoi && !meta('citation_doi').some(d=>d.toLowerCase().replace(/^https?:\/\/(dx\.)?doi.org\//,'')===button.dataset.phcDoi)) {
      errors.push(labels[3]);
    }
    if (/noindex|\bnone\b/i.test([response.headers.get('x-robots-tag'),...meta('robots')].join(' '))) errors.push(labels[4]);
    const canonical = frame.content.querySelector('link[rel="canonical"]');
    if (!canonical) errors.push(labels[5]);
    else if (new URL(canonical.getAttribute('href'),url).href!==url.href) errors.push(labels[6]);
    const pdf = meta('citation_pdf_url')[0];
    if (!pdf) errors.push(labels[7]);
    else {
      try {
        const target = new URL(pdf,url);
        if (target.origin!==location.origin) errors.push(labels[8]);
        else {
          const head = await fetch(target,{...options,method:'HEAD'});
          if (!head.ok || !(head.headers.get('content-type')||'').includes('application/pdf')) errors.push(labels[9]);
        }
      } catch { errors.push(labels[10]); }
    }
    report.textContent = errors.length ? errors.join(' · ') : labels[11];
  } catch {
    report.textContent = labels[12];
  } finally {
    clearTimeout(timer);
    button.disabled=false;
  }
});
