(() => {
 const button=document.querySelector('.nav-toggle'),nav=document.querySelector('#primary-nav');if(!button||!nav)return;
 button.addEventListener('click',()=>{const open=button.getAttribute('aria-expanded')!=='true';button.setAttribute('aria-expanded',String(open));nav.classList.toggle('is-open',open);button.textContent=open?'Close menu':'Menu'});
 nav.addEventListener('click',e=>{if(e.target.closest('a')){button.setAttribute('aria-expanded','false');nav.classList.remove('is-open');button.textContent='Menu'}});
})();
