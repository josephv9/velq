const assert=require('node:assert/strict'),vm=require('node:vm'),fs=require('node:fs');
const source=fs.readFileSync(require('node:path').join(__dirname,'../assets/velq-welcome10-white-v2.js'),'utf8');
function build(storage, accepted) {
 const callbacks={};const nodes={}; const click=()=>{};
 function node(){return {hidden:false,open:false,append(){},remove(){},focus(){},setAttribute(){},removeAttribute(){},closest(){return null},matches(){return false},reportValidity(){return true},addEventListener(event,cb){this[event]=cb;},querySelector(selector){return nodes[selector]??=node();}}}
 const input={value:'test@example.invalid'};const form=node();form.elements={email:input};nodes.form=form;
 const dialog=node();dialog.showModal=()=>{dialog.open=true};dialog.close=()=>dialog.open=false;
 const document={readyState:'complete',hidden:false,activeElement:node(),querySelector(){return null},createElement(tag){return tag==='dialog'?dialog:node()},body:node(),documentElement:{classList:{add(){},remove(){}}}};
 const window={addEventListener(){}};
 const sandbox={document,window,localStorage:{getItem:key=>storage[key]??null,setItem:(k,v)=>storage[k]=v},setTimeout:cb=>callbacks.timer=cb,Date,fetch:async()=>({ok:accepted}),AbortSignal,navigator:{}};
 vm.runInNewContext(source,sandbox);const header=plan=>window.VelqWelcomeOffer.checkoutHeaders([{plan}])['X-Velq-Welcome-Code'];
 return {header,submit:async()=>{callbacks.timer();await form.submit({preventDefault(){}})},storage};
}
(async()=>{const a=build({},true);assert.equal(a.header('once'),undefined);await a.submit();assert.equal(a.header('once'),'VELQ10');assert.equal(a.header('sub'),undefined);assert.equal(a.storage.velq_welcome10_submitted_v1,'1');assert(!JSON.stringify(a.storage).includes('@'));const b=build(a.storage,true);assert.equal(b.header('once'),'VELQ10');assert.equal(b.header('sub'),undefined);const c=build({},false);await c.submit();assert.equal(c.header('once'),undefined);assert.equal(c.storage.velq_welcome10_submitted_v1,undefined);const d=build({velq_welcome10_dismissed_until_v1:String(Date.now()+864e5)},true);assert.equal(d.header('once'),undefined);console.log('PASS: successful signup, persistence, subscription exclusion, failed signup, dismissal, no stored email');})().catch(e=>{console.error(e);process.exitCode=1});
