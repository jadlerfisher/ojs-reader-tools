(() => {
  function start() {
    const panel = document.querySelector('#pd-discussion');
    const index = document.querySelector('#ism-contents');
    const body = document.querySelector('.page_article .inline_html_galley');
    if (!panel || !body) return;
    const side = document.getElementById('ism-side');
    if (side) side.append(panel);
    else body.before(panel);
    const paragraphs = [...body.querySelectorAll(body.querySelector('.article-body p') ? '.article-body p' : 'p')];
    const form = panel.querySelector('.jn-write');
    const select = form?.querySelector('select');
    const pick = form?.querySelector('.jn-pick');
    const cancel = form?.querySelector('.jn-stop');
    const stacked = () => !side?.closest('.ism-wide');
    const jump = (n, scroll = true) => {
      const target = paragraphs[n-1];
      if (!target) return;
      body.querySelectorAll('.jn-mark').forEach(node => node.classList.remove('jn-mark'));
      target.classList.add('jn-mark');
      if (scroll) {
        target.tabIndex = -1;
        target.focus({preventScroll:true});
        target.scrollIntoView({block:'center'});
      }
    };
    const open = () => {
      if (index) index.open = false;
      panel.open = true;
    };
    const resetPick = () => {
      body.querySelectorAll('.jn-choose').forEach(button => button.remove());
      if (pick) pick.textContent=panel.dataset.choose;
    };
    panel.addEventListener('toggle', () => {
      if (panel.open) { if (index) index.open=false; }
      else {
        resetPick();
        body.querySelectorAll('.jn-mark').forEach(node => node.classList.remove('jn-mark'));
      }
    });
    index?.addEventListener('toggle',()=>{ if (index.open) panel.open=false; });
    document.querySelectorAll('a[href="#pd-discussion"]').forEach(a => a.addEventListener('click',()=>{
      open();
      panel.querySelector('summary').focus({preventScroll:true});
    }));
    const showHash = () => {
      // A fragment matching the thread element would also scroll the document
      // to the sticky sidebar after the highlighted paragraph came into view.
      const review = /^#review-(\d+)$/.exec(location.hash);
      if (review) {
        const target = panel.querySelector('#jn-thread-'+review[1]);
        if (target) {
          open();
          jump(Number(target.dataset.n),!stacked());
          const list = panel.querySelector('.jn-body');
          list.scrollTop += target.getBoundingClientRect().top-list.getBoundingClientRect().top;
          if (stacked()) panel.scrollIntoView({block:'start'});
        }
      }
      if (location.hash === '#pd-discussion') {
        open();
        if (stacked()) panel.scrollIntoView({block:'start'});
      }
    };
    window.addEventListener('hashchange',showHash);
    panel.querySelectorAll('.jn-thread').forEach(thread=>{
      const n=Number(thread.dataset.n);
      const para=paragraphs[n-1];
      if(!para) return;
      if(!para.id) para.id='pd-passage-'+n;
      const link=thread.querySelector('.jn-jump');
      link.href='#'+para.id;
      link.addEventListener('click',event=>{event.preventDefault(); jump(n);});
      if(!para.querySelector('.jn-marker')){
        const marker=document.createElement('button');
        marker.className='jn-marker';marker.type='button';marker.textContent=panel.dataset.notes;
        marker.setAttribute('aria-label',panel.dataset.readNotes.replace('__N__',String(n)));
        marker.addEventListener('click',()=>{
          open();jump(n,false);
          link.focus({preventScroll:true});
          const list=panel.querySelector('.jn-body');
          list.scrollTop += thread.getBoundingClientRect().top-list.getBoundingClientRect().top;
          if (stacked()) panel.scrollIntoView({block:'start'});
        });
        para.append(' ',marker);
      }
    });
    showHash();
    if (!form) return;
    const write = (n,reply='0') => {
      form.closest('details').open=true;
      select.value = [...select.options].find(o=>Number(o.dataset.n)===n)?.value || '';
      form.elements.note.value=reply;
      select.disabled=reply!=='0';
      cancel.hidden=reply==='0';
      pick.hidden=!cancel.hidden;
      form.querySelector('label[for="jn-message"]').textContent=cancel.hidden?panel.dataset.note:panel.dataset.reply;
      resetPick();
      jump(n,false);
      form.elements.noteText.focus();
    };
    select.addEventListener('change',()=>jump(Number(select.selectedOptions[0].dataset.n),!stacked()));
    pick.hidden=false;
    pick.addEventListener('click',()=>{
      if(body.querySelector('.jn-choose')){resetPick();return;}
      pick.textContent=panel.dataset.cancel;
      for(const option of select.options){
        const n=Number(option.dataset.n);
        if(!paragraphs[n-1]) continue;
        const button=document.createElement('button');
        button.type='button';button.className='jn-choose';button.textContent=panel.dataset.pick.replace('__N__',String(n));
        button.addEventListener('click',()=>write(n));
        paragraphs[n-1].append(button);
      }
      const visible=[...body.querySelectorAll('.jn-choose')].find(b=>b.getBoundingClientRect().top>0);
      (visible||body.querySelector('.jn-choose'))?.focus();
    });
    form.addEventListener('submit',()=>resetPick());
    panel.querySelectorAll('.jn-respond').forEach(button=>{
      button.hidden=false;
      button.addEventListener('click',()=>write(Number(button.closest('.jn-thread').dataset.n),button.dataset.reply));
    });
    cancel.addEventListener('click',()=>write(Number(select.selectedOptions[0].dataset.n)));
  }
  if (document.readyState==='loading') document.addEventListener('DOMContentLoaded',start,{once:true});
  else start();
})();
