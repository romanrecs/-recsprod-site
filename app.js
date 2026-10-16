'use strict';
const menuButton=document.querySelector('.menu-toggle');
const navigation=document.querySelector('#navigation');
function closeMenu(){navigation?.classList.remove('open');menuButton?.setAttribute('aria-expanded','false');}
menuButton?.addEventListener('click',()=>{const expanded=menuButton.getAttribute('aria-expanded')==='true';menuButton.setAttribute('aria-expanded',String(!expanded));navigation.classList.toggle('open',!expanded);});
navigation?.addEventListener('click',e=>{if(e.target.closest('a'))closeMenu();});
document.addEventListener('keydown',e=>{if(e.key==='Escape'&&navigation?.classList.contains('open')){closeMenu();menuButton.focus();}});
const copyright=document.querySelector('#copyright-year');if(copyright)copyright.textContent=new Date().getFullYear();
const clean=s=>s.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();
const list=document.querySelector('#tour-list');
if(list){
 const dates=window.RECS_TOUR||[];
 const today=new Intl.DateTimeFormat('sv-SE',{timeZone:'Europe/Paris'}).format(new Date());
 let year='all',showAll=false;
 const search=document.querySelector('#city-search'),more=document.querySelector('#more-dates'),count=document.querySelector('#tour-count');
 const formatter=new Intl.DateTimeFormat('fr-FR',{day:'2-digit',month:'short',year:'numeric',timeZone:'Europe/Paris'});
 function render(){
  const query=clean(search.value.trim());
  const available=dates.filter(d=>d.date>=today&&(year==='all'||d.date.startsWith(year))&&clean(d.city).includes(query));
  const visible=showAll?available:available.slice(0,6);
  list.replaceChildren();
  for(const date of visible){
   const row=document.createElement('div');row.className='tour-row';
   const time=document.createElement('time');time.className='tour-date';time.dateTime=date.date;time.textContent=formatter.format(new Date(date.date+'T12:00:00Z'));
   const city=document.createElement('div');city.className='tour-city';city.textContent=date.city;
   if(date.time){const hour=document.createElement('small');hour.textContent=date.time;city.append(hour);}
   const link=document.createElement('a');link.href=date.url;link.target='_blank';link.rel='noopener';link.append(date.url==='https://linktr.ee/laurentbaffieofficiel'?'Infos officielles ':'Billetterie ');
   const arrow=document.createElement('span');arrow.textContent='↗';arrow.setAttribute('aria-hidden','true');link.append(arrow);link.setAttribute('aria-label',`Billetterie : ${date.city}, ${time.textContent}${date.time?' à '+date.time:''}`);
   row.append(time,city,link);list.append(row);
  }
  if(!visible.length){const p=document.createElement('p');p.className='empty';p.textContent=query?'Aucune date ne correspond à cette ville. Consultez aussi l’actualité officielle.':'Aucune date à venir dans cette sélection. Consultez l’actualité officielle.';list.append(p);}
  more.hidden=available.length<=6;more.textContent=showAll?'Réduire la liste −':'Afficher toutes les dates +';
  count.textContent=available.length?`${visible.length} / ${available.length} date${available.length>1?'s':''} à venir`:'';
 }
 document.querySelectorAll('[data-year]').forEach(button=>button.addEventListener('click',()=>{year=button.dataset.year;showAll=false;document.querySelectorAll('[data-year]').forEach(b=>{b.classList.toggle('active',b===button);b.setAttribute('aria-pressed',String(b===button));});render();}));
 search.addEventListener('input',()=>{showAll=false;render();});
 more.addEventListener('click',()=>{showAll=!showAll;render();if(!showAll)document.querySelector('#tournee').scrollIntoView();});
 render();
}
document.querySelectorAll('[data-archive]').forEach(button=>button.addEventListener('click',()=>{const category=button.dataset.archive;document.querySelectorAll('[data-archive]').forEach(b=>{b.classList.toggle('active',b===button);b.setAttribute('aria-pressed',String(b===button));});document.querySelectorAll('[data-artist-group]').forEach(group=>{group.hidden=category!=='all'&&group.dataset.artistGroup!==category;});document.querySelectorAll('.archive-item').forEach(item=>{item.hidden=category!=='all'&&item.dataset.category!==category;});}));
