/* EDIT: menu links live here, one place for every page */
//const PAGES=[["whats new","whats_new.html"],["posts","posts.html"],["discuss","discuss.html"],["archives","archives.html"],["profile","profile.html"]];
const PAGES=[["home","index.html"],["whats new","whats_new.html"],["posts","posts.html"],["discuss","discuss.html"],["archives","archives.html"],["profile","profile.html"]];

document.documentElement.classList.add('js');
const fmt=t=>t.replace(/\bnew\b/,'<span class="new">new</span>');
//const here=location.pathname.split('/').pop();
const here=location.pathname.split('/').pop()||'index.html';

/* header: logo shows the page name (set data-logo in each html file) */
const hd=document.getElementById('site-header');
if(hd){
  const logo=hd.dataset.logo;
  hd.className='bar';
  hd.innerHTML=`<a class="logo ${logo?'big':''}" href="index.html">${fmt(logo||'Find My Theme')}</a><nav>`+
    PAGES.filter(p=>p[1]!==here).map(p=>`<a href="${p[1]}">${fmt(p[0])}</a>`).join('')+`</nav>`;
  /* movement: header hides when scrolling down, returns when scrolling up */
  let last=0;
  addEventListener('scroll',()=>{const y=scrollY;hd.classList.toggle('hide',y>last&&y>120);last=y},{passive:true});
}

/* footer */
const ft=document.getElementById('site-footer');
if(ft){ft.className='foot';ft.textContent='© '+new Date().getFullYear()+' Find My Theme'}

/* movement: fade and slide in on scroll, children staggered */
const io=new IntersectionObserver(es=>es.forEach(e=>{
  if(!e.isIntersecting)return;
  e.target.classList.add('in');io.unobserve(e.target);
  setTimeout(()=>{e.target.style.transitionDelay='';e.target.classList.add('done')},900); /* frees hover transitions */
}),{threshold:.12});
document.querySelectorAll('.reveal').forEach(el=>{
  el.style.transitionDelay=([...el.parentElement.children].indexOf(el)*90)+'ms';io.observe(el);
});

/* profile stats count up */
document.querySelectorAll('[data-count]').forEach(el=>{
  const end=+el.dataset.count;let n=0;
  const t=setInterval(()=>{n+=Math.ceil(end/30);if(n>=end){n=end;clearInterval(t)}el.textContent=n},40);
});

/* discuss: adds a comment on screen (not saved; needs a backend to keep) */
const f=document.getElementById('cform');
if(f)f.addEventListener('submit',e=>{
  e.preventDefault();
  const who=f.elements.who.value.trim()||'anon',msg=f.elements.msg.value.trim();
  if(!msg)return;
  const d=document.createElement('div');d.className='cmt';
  d.innerHTML='<b></b><p></p>';d.firstChild.textContent=who;d.lastChild.textContent=msg;
  document.getElementById('clist').prepend(d);f.reset();
});

/* ===== SIGN IN POP-UP ===== */
const dlg=document.getElementById('signin');
if(dlg){
  /* adds a "sign in" link at the end of the nav bar */
  const nav=document.querySelector('.bar nav');
  if(nav){
    const a=document.createElement('a');a.href='#signin';a.textContent='sign in';nav.append(a);
    a.addEventListener('click',e=>{e.preventDefault();dlg.showModal()});
  }
  const sf=document.getElementById('signin-form'),em=document.getElementById('si-email'),
        pw=document.getElementById('si-pass'),msg=document.getElementById('si-msg');

  document.getElementById('signin-close').onclick=()=>dlg.close();
  dlg.addEventListener('click',e=>{if(e.target===dlg)dlg.close()});   /* click outside closes */
  document.getElementById('si-show').onclick=function(){
    const hidden=pw.type==='password';pw.type=hidden?'text':'password';this.textContent=hidden?'hide':'show';
  };

  sf.addEventListener('submit',e=>{
    e.preventDefault();msg.className='msg';
    if(!/^\S+@\S+\.\S+$/.test(em.value.trim())){msg.textContent='enter a valid email';em.focus();return}
    if(pw.value.length<6){msg.textContent='password needs at least 6 characters';pw.focus();return}
    msg.textContent='signed in as '+em.value.trim();msg.className='msg ok';
    /* EDIT: replace the line above with a real request to your server */
    setTimeout(()=>{dlg.close();sf.reset();msg.textContent=''},1200);
  });
}