const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const source=fs.readFileSync(process.argv[2],'utf8');
const add=source.slice(source.indexOf('function add(text)'),source.indexOf('form.onsubmit'));
function node(tag,text=''){return {tag,text,children:[],append(n){this.children.push(n)}};}
const messages=node('div');
const ctx={URL,location:{origin:'http://127.0.0.1:28766'},messages,document:{createElement:tag=>node(tag),createTextNode:text=>node('#text',text)}};
vm.createContext(ctx);vm.runInContext(add,ctx);
const cases=[['plain','Unduh /pegawai/download-arsip/97',1],['markdown','[unduh](/pegawai/download-arsip/97)',1],['absolute','http://127.0.0.1:28766/pegawai/download-arsip/97',1],['external','https://evil.test/pegawai/download-arsip/97',0],['protocol relative','//evil.test/pegawai/download-arsip/97',0],['javascript','[x](javascript:alert(1))',0],['invalid suffix','/pegawai/download-arsip/97evil',0],['html','<img src=x onerror=alert(1)>',0]];
let failures=0;
for(const [name,text,count] of cases){ctx.add(text);const p=messages.children.at(-1),links=p.children.filter(x=>x.tag==='a');try{assert.equal(links.length,count);for(const a of links){assert.equal(new URL(a.href).origin,ctx.location.origin);assert.equal(a.textContent,'Unduh PBT');}assert(!p.children.some(x=>x.tag==='img'));console.log('PASS',name);}catch(e){failures++;console.log('FAIL',name,e.message);}}
process.exitCode=failures?1:0;
