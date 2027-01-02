const {chromium}=require('playwright'),fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
const root=path.resolve(__dirname,'../..'),out=process.argv[2]||'/tmp';
// Les chiffres › Mois, « Les douze derniers mois » : la mesure « CA net / ETP » et le trait du minimum décidé.
// La mesure ne doit paraître que quand TF Buddy rend les heures du personnel ; sans elles, la carte ne bouge pas.
const MOIS=['janv.','févr.','mars','avr.','mai','juin','juil.','août','sept.','oct.','nov.','déc.'],TVA=1.06;
const N=[['2025-12',134000,12600,9.2],['2026-01',102000,9800,8.2],['2026-02',99000,9500,8.0],['2026-03',112000,10600,8.4],['2026-04',118000,11000,8.6],['2026-05',121000,11300,8.9],['2026-06',116000,10900,9.1],['2026-07',108000,10100,9.3],['2026-08',101000,9400,9.0],['2026-09',119000,11200,8.7],['2026-10',124000,11600,8.6],['2026-11',127000,11800,8.5],['2026-12',146000,13200,9.0]];
const N1=N.map(([ym,ca,tk,etp])=>[(+ym.slice(0,4)-1)+ym.slice(4),Math.round(ca*0.93),Math.round(tk*0.95),+(etp*1.02).toFixed(1)]);
const finDe=ym=>{const d=new Date(+ym.slice(0,4),+ym.slice(5,7),0,12);return d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')+'-'+String(d.getDate()).padStart(2,'0');};
// Décembre 2026 clos, dimanches fermés : la page ouvre sur un mois entier, comme en magasin.
const exploitation=()=>{const jours=[];for(let d=1;d<=31;d++){const date='2026-12-'+String(d).padStart(2,'0'),dow=new Date(date+'T12:00:00').getDay(),ferme=dow===0,base=4100+(dow===6?2600:dow===5?1500:0)+(d>18?1800:0);
jours.push({date,jour:((dow+6)%7)+1,court:['dim.','lun.','mar.','mer.','jeu.','ven.','sam.'][dow]+' '+d,objectif:ferme?null:Math.round(base*0.97),ferme,nonLu:false,passe:true,aujourdhui:false,ca:ferme?null:base,caHt:ferme?null:Math.round(base/TVA),tickets:ferme?null:Math.round(base/11.1)});}
const ca=jours.reduce((t,j)=>t+(j.ca||0),0),tickets=jours.reduce((t,j)=>t+(j.tickets||0),0),caHt=Math.round(ca/TVA);
return {vue:'mois',date:'2026-12-31',du:'2026-12-01',au:'2026-12-31',aujourdhui:'2027-01-01',jusqua:'2026-12-31',enCours:false,seuils:{food:28,labour:32,overhead:14},reseau:{panier:10.9,netPct:7.4},
magasins:[{shopId:'12',magasin:'Gosselies',ouvert:true,objectif:143000,objectifSource:'budget',sansBudget:[],attendu:143000,prevu:0,realise:ca,reste:0,ecart:ca-143000,atteinte:+(ca/143000).toFixed(4),tickets,panier:+(ca/tickets).toFixed(2),caHt,tva:ca-caHt,tvaPart:5.7,tvaSource:'rapport de caisse',pnlBase:'ht',
coutMatiere:Math.round(caHt*0.272),coutMatierePct:27.2,margeBrute:Math.round(caHt*0.728),margeBrutePct:72.8,invendus:Math.round(caHt*0.018),invendusPct:1.8,invendusPieces:412,invendusDeclare:true,
labour:Math.round(caHt*0.331),labourPct:33.1,overhead:Math.round(caHt*0.129),overheadPct:12.9,net:Math.round(caHt*0.25),netPct:25.0,motifNet:null,joursOuverts:[1,2,3,4,5,6],jours}]};};
const page_html=`<!doctype html><html lang="fr"><head><meta charset="utf-8">
<link rel="stylesheet" href="/assets/css/shop-dashboard/dashboard.css"><link rel="stylesheet" href="/assets/css/shop-dashboard/panel.css">
<style>body{margin:0;background:#f6f4f0;font-family:system-ui,sans-serif}#sd{padding:18px}</style></head><body><div id="sd"></div>
<script>window.DashTfb={esc:s=>String(s==null?'':s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])),fetch:(u,i)=>window.fetch(u,i)};</script>
<script src="/assets/js/shop-dashboard/figures.js"></script>
<script>window.addEventListener('load',function(){document.getElementById('sd').appendChild(window.DashChiffres.racine(12,{apiBase:'/api',vue:'mois',date:'2026-12-31',aller:function(){},nomShop:'Gosselies'}));});</script></body></html>`;
(async()=>{const browser=await chromium.launch({headless:true,executablePath:process.env.CHROMIUM_PATH||undefined,args:['--no-sandbox']});let checks=0;const check=(value,message)=>{assert(value,message);checks++;};
try{for(const [cas,width] of [['sans-heures',1920],['avec-heures',1920],['avec-heures',1280]]){
const heures=cas==='avec-heures',page=await browser.newPage({viewport:{width,height:1080},deviceScaleFactor:1,locale:'fr-BE',timezoneId:'Europe/Brussels'}),errors=[];
// Le serveur rend toujours caNet ; etp reste null tant que les heures ne viennent pas. Août n'a jamais ses heures :
// un mois sans ETP ne doit ni tracer de point ni casser le cumul.
const bloc=([ym,ca,tk,etp])=>({source:'TF Buddy',ca,tickets:tk,articles:Math.round(tk*2.4),panier:+(ca/tk).toFixed(2),caComptoir:Math.round(ca*0.93),ticketsComptoir:Math.round(tk*0.97),caNet:Math.round(ca/TVA),etp:heures&&ym!=='2026-08'?etp:null});
const ventes={shop:'12',vue:'mois',source:'TF Buddy',n1Motif:null,etpMinimum:13000,semaines:N.map((m,i)=>Object.assign({iso:+m[0].slice(5,7),lab:MOIS[+m[0].slice(5,7)-1],du:m[0]+'-01',au:finDe(m[0]),enCours:false,futur:false,joursServis:null,n1:Object.assign({du:N1[i][0]+'-01'},bloc(N1[i]))},bloc(m)))};
page.on('pageerror',e=>errors.push(e.message));
await page.route('**/*',async route=>{const url=new URL(route.request().url());
if(url.pathname==='/')return route.fulfill({contentType:'text/html; charset=utf-8',body:page_html});
if(url.pathname.startsWith('/assets/')){const f=path.join(root,'public',url.pathname.slice(1));return fs.existsSync(f)?route.fulfill({path:f}):route.fulfill({status:404,body:''});}
if(url.pathname==='/api/exploitation/periode')return route.fulfill({json:exploitation()});
if(url.pathname==='/api/ventes/semaines')return route.fulfill({json:ventes});
return route.fulfill({status:404,contentType:'application/json',body:'{"error":"non lu"}'});});
await page.goto('https://panel.test/');await page.waitForSelector('.qb-douze .db-s6');
const mesures=await page.locator('.qb-douze [data-s12m]').allTextContents();
if(!heures){
  check(mesures.join('|')==='Clients|Panier moyen|Articles par client','Sans les heures, la carte garde ses trois mesures');
  check(await page.locator('.qb-douze [data-s12m=caEtp]').count()===0,'Sans les heures, « CA net / ETP » ne paraît pas');
  check(await page.locator('.qb-douze svg line[stroke="#3f7a52"]').count()===0,'Sans la mesure, pas de trait du minimum');
}else{
  check(mesures.at(-1)==='CA net / ETP','Avec les heures, une quatrième mesure paraît, en dernier');
  await page.click('.qb-douze [data-s12m=caEtp]');await page.waitForTimeout(250);
  const legende=(await page.locator('.qb-douze .db-axe').first().textContent()||'').replace(/\s+/g,' ');
  check(legende.includes('CA net par ETP du mois'),'La légende nomme la mesure');
  check(/minimum décidé 13\s*000 € par ETP/.test(legende),'La légende nomme le minimum décidé et sa valeur');
  check(await page.locator('.qb-douze svg line[stroke="#3f7a52"]').count()===1,'Le minimum est un trait, tracé une seule fois');
  const svg=await page.locator('.qb-douze svg').first().innerHTML();
  // 146 000 € TTC ÷ 1,06 ÷ 9 ETP = 15,3 k€. Le CA encaissé donnerait 16,2 k€ : la mesure divise bien le CA net.
  check(svg.includes('15,3 k€')&&!svg.includes('16,2 k€'),'La mesure divise le CA net, pas le CA encaissé');
  check(await page.locator('.qb-douze svg circle[fill="#B03048"]').count()===11,'Le mois sans heures lues ne trace pas de point');
  const texte=await page.locator('.qb-douze').innerText();
  check(!/NaN|Infinity|undefined/.test(texte),'Un mois sans ETP ne produit pas de calcul invalide');
  check(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'La carte ne déborde pas à '+width+' px');
  if(width===1920)await page.locator('.qb-douze .db-card').screenshot({path:path.join(out,'figures-ca-net-etp.png')});
}
check(errors.length===0,'Aucune exception du navigateur ('+cas+', '+width+' px)');await page.close();}
console.log('PASS: '+checks+' vérifications du CA net par ETP, sans et avec les heures, à 1920 et 1280 px');}finally{await browser.close();}})().catch(e=>{console.error(e);process.exitCode=1;});
