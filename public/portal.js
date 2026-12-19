const toggle=document.querySelector('#toggle-nav'),menu=document.querySelector('#nav'),account=document.querySelector('.account-menu');
function nav(open){menu?.classList.toggle('open',open);toggle?.setAttribute('aria-expanded',String(open))}
toggle?.addEventListener('click',()=>nav(!menu.classList.contains('open')));
for(const type of ['pointerdown','focusin'])document.addEventListener(type,e=>{if(account&&!account.contains(e.target))account.open=false;if(!menu?.contains(e.target)&&!toggle?.contains(e.target))nav(false)});
document.addEventListener('keydown',e=>{if(e.key==='Escape'){if(account?.open){account.open=false; account.querySelector('summary').focus()}if(menu?.classList.contains('open')){nav(false);toggle.focus()}}});
for(const btn of document.querySelectorAll('[data-password]'))btn.addEventListener('click',()=>{const field=document.getElementById(btn.dataset.password);field.type=field.type==='password'?'text':'password';btn.textContent=field.type==='password'?'Lihat':'Sembunyikan'});
for(const f of document.querySelectorAll('input[type=file][data-limit]'))f.addEventListener('change',()=>{f.setCustomValidity(f.files[0]?.size>Number(f.dataset.limit)?'Ukuran berkas melebihi batas yang diizinkan.':'');f.reportValidity()});
