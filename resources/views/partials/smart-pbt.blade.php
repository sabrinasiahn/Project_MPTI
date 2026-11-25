<button id="chat-toggle" class="btn-gold" style="position:fixed;bottom:20px;right:20px;z-index:1060" aria-expanded="false">Asisten PBT</button>
<section id="chat-panel" hidden style="position:fixed;bottom:75px;right:12px;width:min(380px,calc(100vw - 24px));max-height:70vh;background:white;color:#222;border:1px solid #ddd;border-radius:12px;padding:16px;z-index:1060;box-shadow:0 4px 24px #0003">
<div style="display:flex;justify-content:space-between;align-items:center;gap:8px"><h2 style="font-size:18px;margin:0">Asisten SMART-PBT</h2><button type="button" id="chat-close" class="btn-close" aria-label="Tutup asisten"></button></div>
<div id="chat-messages" aria-live="polite" style="height:280px;max-height:40vh;overflow:auto;white-space:pre-wrap;overflow-wrap:anywhere">
@if(config('services.omniroute.key'))
OmniRoute dikonfigurasi untuk chat. OCR {{ config('services.document_ocr.engine') === 'local' ? 'lokal' : 'visual OmniRoute, dengan fallback lokal' }}.
@else
Kunci OmniRoute belum diatur; chat bebas tidak tersedia. OCR lokal tetap tersedia.
@endif
Ketik ‘baca dokumen nomor 61/2022’. Dokumen hanya dibaca sesuai permintaan, lalu hasilnya disimpan dalam cache.</div>
<div id="chat-status" role="status" aria-live="polite" aria-atomic="true"></div>
<form id="chat-form" aria-busy="false"><label for="chat-question">Pertanyaan</label><input id="chat-question" class="form-control" maxlength="2000" required><button class="btn-gold mt-2">Kirim</button></form>
</section>
<script>
document.addEventListener('DOMContentLoaded',()=>{
const toggle=document.getElementById('chat-toggle'), panel=document.getElementById('chat-panel'), form=document.getElementById('chat-form'), messages=document.getElementById('chat-messages');
const setOpen=o=>{panel.hidden=!o;toggle.setAttribute('aria-expanded',o);toggle.textContent=o?'Tutup asisten':'Asisten PBT';if(o)document.getElementById('chat-question').focus();};toggle.onclick=()=>setOpen(panel.hidden);document.getElementById('chat-close').onclick=()=>setOpen(false);document.addEventListener('keydown',e=>{if(e.key==='Escape'&&!panel.hidden)setOpen(false);});
function add(text){
text=text.replace(/\[([^\]]*)\]\(([^)\s]+)\)/g,'$2').replace(/\*\*([^*]+)\*\*/g,'$1').replace(/^\s*[*-]\s+/gm,'• ').replace(/(^|\s)\*([^*\n]+)\*(?=\s|$)/g,'$1$2');
const p=document.createElement('p');
p.append(document.createTextNode(text));messages.append(p);messages.scrollTop=messages.scrollHeight;

}
form.onsubmit=async e=>{e.preventDefault();const input=document.getElementById('chat-question'),button=form.querySelector('button'),status=document.getElementById('chat-status');if(button.disabled||!input.value.trim())return;add('Anda: '+input.value);button.disabled=true;input.disabled=true;form.setAttribute('aria-busy','true');status.textContent='Sedang mengetik…';try{const r=await fetch('/chatbot',{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},body:JSON.stringify({message:input.value})});const d=await r.json();add(d.answer||d.message||'Asisten tidak tersedia.');for(const link of (Array.isArray(d.downloads)?d.downloads:[])){if(typeof link.url!=='string'||!/^\/pegawai\/download-arsip\/[1-9][0-9]*$/.test(link.url))continue;const p=document.createElement('p'),a=document.createElement('a');a.href=link.url;a.textContent=typeof link.label==='string'?link.label:'Unduh PBT';p.append(a);messages.append(p);}messages.scrollTop=messages.scrollHeight;input.value='';}catch{add('Koneksi gagal. Coba lagi.');}finally{status.textContent='';form.setAttribute('aria-busy','false');input.disabled=false;button.disabled=false;}};
const upload=document.getElementById('formUpload');if(upload){const button=document.createElement('button');button.type='button';button.className='btn-gold mt-2 mb-3';button.textContent='Baca otomatis (OCR)';const status=document.createElement('p');status.setAttribute('aria-live','polite');document.getElementById('filePBT').after(button,status);button.onclick=async()=>{if(!document.getElementById('filePBT').files.length){status.textContent='Pilih dokumen terlebih dahulu.';return;}button.disabled=true;status.textContent='Membaca dokumen…';try{const data=new FormData(upload),headers={'Accept':'application/json'};const xsrf=document.cookie.split('; ').find(cookie=>cookie.startsWith('XSRF-TOKEN='));if(xsrf){data.delete('_token');headers['X-XSRF-TOKEN']=decodeURIComponent(xsrf.slice('XSRF-TOKEN='.length));}const r=await fetch('/pbt/ocr',{method:'POST',headers,body:data});const d=await r.json();if(!r.ok)throw new Error(d.message||'OCR gagal.');for(const field of ['nomor','tahun','kecamatan','kelurahan'])if(String(d.data[field]??'').trim())upload.elements[field].value=d.data[field];status.style.whiteSpace='pre-wrap';status.textContent=d.data.text ? (d.data.warning||'OCR lokal — periksa teks dan isi metadata manual.')+'\n\n'+d.data.text : 'Periksa dan koreksi hasil OCR sebelum menyimpan.';}catch(e){status.textContent=e.message;}finally{button.disabled=false;}};}
});
</script>
