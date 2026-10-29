(()=>{
'use strict';const form=document.getElementById('schedule-pdf-export');if(!form)return;
const date=form.elements.start_date,days=form.elements.days,layout=form.elements.layout,button=form.querySelector('button'),preview=form.querySelector('[data-print-preview]');
const ymd=d=>`${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
const monday=new Date();monday.setDate(monday.getDate()-(monday.getDay()+6)%7);date.value=ymd(monday);
function update(){if(!date.value)return;const until=new Date(date.value+'T12:00:00');until.setDate(until.getDate()+Number(days.value)-1);preview.textContent=date.value+' – '+ymd(until)+' · '+form.querySelector('[data-print-hint]').textContent+(layout.value==='departments'?' · '+form.querySelector('[data-print-departments]').textContent:'');}
window.addEventListener('team-schedule-range',e=>{date.value=e.detail.start;update();});form.addEventListener('change',update);
form.addEventListener('submit',async e=>{e.preventDefault();if(button.disabled||!form.reportValidity())return;button.disabled=true;try{await downloadPdf('/team/schedule.pdf',{start_date:date.value,days:days.value,layout:layout.value},'team-schedule.pdf');}finally{button.disabled=false;}});update();
})();
