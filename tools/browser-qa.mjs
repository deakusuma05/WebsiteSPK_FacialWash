import { chromium } from 'playwright-core';
import fs from 'node:fs';
import assert from 'node:assert/strict';
const baseURL = process.env.QA_URL || 'http://127.0.0.1:8000';
if (!['127.0.0.1','localhost'].includes(new URL(baseURL).hostname)) throw Error('Local QA only');
const browser = await chromium.launch({channel:process.env.QA_BROWSER || 'msedge', headless:true});
const dir = 'docs/evidence/';
const math = JSON.parse(fs.readFileSync(dir+'math.json'));
const result = {pages:[], errors:[], scores:0, products:0};
const page = await browser.newPage({baseURL});
page.setDefaultTimeout(7000);
page.on('pageerror', e=>result.errors.push(e.name+': '+e.message.slice(0,100)));
page.on('console', msg=>{if(msg.type()==='error')result.errors.push(msg.text().slice(0,110))});
await page.route('https://fonts.**/*', r=>r.fulfill({body:'',contentType:'text/css'}));
async function visit(path){
  const response=await page.goto(path,{waitUntil:'domcontentloaded'});
  await page.waitForTimeout(250);
  const info=await page.evaluate(async()=>{
    const images=[...document.querySelectorAll('main img')];
    const broken=[];
    for(const i of images){
      i.loading='eager';
      try{await i.decode()}catch{broken.push(i.src.split('/').pop())}
    }
    return {width:innerWidth, overflow:Math.max(0,document.documentElement.scrollWidth-innerWidth),broken,images:images.length};
  });
  result.pages.push({path,status:response.status(),...info});
  assert.equal(response.status(),200);
  return info;
}
const shot=name=>page.screenshot({path:dir+name+'.jpg',quality:77});
try{
  for(const width of [375,390,768,1024,1366,1440]){
    await page.setViewportSize({width,height:850});
    for(const path of ['/','/find-my-match','/discover','/recommendations/general','/saw-calculations']){
      await visit(path);
      if(path==='/find-my-match')await shot('wizard-'+width);
    }
  }
  const codes=new Set();
  for(let i=1;i<=3;i++){
    await visit('/discover?page='+i);
    for(const code of await page.locator('main img').evaluateAll(imgs=>imgs.map(i=>i.src.split('/').pop().split('.')[0])))codes.add(code);
  }
  result.products=codes.size;
  const detail=await page.locator('main a[href*="/products/"]').first().getAttribute('href');
  await visit(new URL(detail,baseURL).pathname);
  for(const path of ['/about','/faq','/compare?codes[]=A1&codes[]=A2','/admin/login'])await visit(path);
  for(const [key,code] of Object.entries({N1:'N1-BASELINE',N2:'N2-BASELINE',AIJ:'AIJ-COMBINED-SIM'})){
    await visit('/saw-calculations?scenario=SAW-'+code);
    const rows=await page.locator('main table').evaluateAll(tables=>tables.flatMap(t=>[...t.querySelectorAll('tbody tr')].map(tr=>tr.textContent.trim().replace(/\s+/g,' '))));
    for(const [alt,r] of Object.entries(math[key].comparison)){
      const line=rows.find(s=>s.split(/\W+/).includes(alt)&&s.includes(r.score.toFixed(10).replace('.',',')) && s.startsWith('#'+r.rank));
      if(!line)throw Error('Unexpected '+key+' '+alt+' sample: '+rows.find(s=>s.includes(alt))?.slice(0,105));
      result.scores++;
    }
  }
  await visit('/find-my-match');
  await page.getByText('Mulai Konsultasi Baru',{exact:true}).first().click();
  await page.locator('[name=filter_by_skin]').check();
  await page.locator('main button[type=submit]').last().click();
  await page.getByText(/Pertanyaan Berikutnya/).click();
  await page.locator('dialog[open]').waitFor();
  await page.getByText('Mengerti').click();
  const equal=page.getByRole('button',{name:/Sama Penting/});
  await equal.click();
  await page.getByText('Simpan Sementara').click();
  await page.reload();
  await page.getByText(/Jawaban sementara|Progres Kuesioner/).first().waitFor();
  for(let i=1;i<=10;i++){
    await equal.click();
    const calc=page.getByText('Hitung Rekomendasi Saya');
    await calc.waitFor({state:i===10?'visible':'hidden'});
    if(i<10)await page.getByText(/Pertanyaan Berikutnya/).click();
    else await calc.click();
  }
  await page.getByText(/Filter klaim aktif/).first().waitFor();
  await page.getByText('Ranking Pilihan Saya',{exact:true}).click();
  await page.getByText('Reset Filter',{exact:true}).first().click();
  await page.getByText('Lihat Detail Perhitungan',{exact:true}).click();
  await page.waitForURL('**/calculations');
  result.wizard=true;
  assert(!result.errors.length&&!result.pages.some(p=>p.broken.length||p.overflow));
} catch(e) {
  result.failure=e.message.split('\n')[0].replace(/[a-f0-9]{40,}/gi,'[token]');
  console.error(result.failure);
  process.exitCode=1;
} finally {
  fs.writeFileSync(dir+'browser.json',JSON.stringify(result,null,2).replace(/[a-f0-9]{40,}/gi,'[token]'));
  console.log(result.pages.length,result.scores,result.errors.length,result.pages.filter(p=>p.overflow||p.broken.length).length);
  await browser.close();
}
