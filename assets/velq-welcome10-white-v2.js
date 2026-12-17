/* Velq welcome offer: client subscription API only after user submits. */
(() => {
  'use strict';
  if (window.__velqWelcomePopup) return;
  window.__velqWelcomePopup = true;
  const dismissedKey = 'velq_welcome10_dismissed_until_v1';
  const joinedKey = 'velq_welcome10_submitted_v1';
  const listId = 'WTBT6W';
  const company = 'RCNCJb';
  const code = 'VELQ10';
  let attempted = false, inFlight = false, previous = null, dialog = null, teaser = null;
  let dismissedHere = false, teaserDismissedHere = false, joinedHere = false;
  const teaserDismissedKey = 'velq_welcome10_teaser_dismissed_until_v1';
  const read = key => { try { return localStorage.getItem(key); } catch { return null; } };
  const write = (key, value) => { try { localStorage.setItem(key, value); } catch {} };
  const isJoined = () => joinedHere || read(joinedKey) === '1';
  // Functional offer state only: no email or optional tracking data is saved.
  window.VelqWelcomeOffer = Object.freeze({
    checkoutHeaders(items) {
      const headers = {'Content-Type':'application/json'};
      if (isJoined() && Array.isArray(items) && items.some(item => item.plan === 'once')) {
        headers['X-Velq-Welcome-Code'] = code;
      }
      return headers;
    }
  });
  const isDismissed = () => dismissedHere || Number(read(dismissedKey))>Date.now();
  const dismiss = () => { dismissedHere=true; write(dismissedKey, String(Date.now()+7*864e5)); };
  function syncTeaser() {
    const visible = isDismissed() && !isJoined() && !teaserDismissedHere && !(Number(read(teaserDismissedKey))>Date.now()) && !dialog?.open && !inFlight;
    if (visible && !teaser) {
      teaser=document.createElement('div');teaser.id='vq-welcome-teaser';teaser.hidden=true;
      teaser.innerHTML='<button class="vqw-teaser-open" type="button" aria-label="Reopen 10% off email signup" aria-haspopup="dialog"><span>10% OFF</span></button><button class="vqw-teaser-close" type="button" aria-label="Dismiss discount tab">×</button>';
      teaser.querySelector('.vqw-teaser-open').onclick=()=>show(true);
      teaser.querySelector('.vqw-teaser-close').onclick=()=>{teaserDismissedHere=true;write(teaserDismissedKey,String(Date.now()+7*864e5));syncTeaser();};
      document.body.append(teaser);
    }
    if(teaser)teaser.hidden=!visible;
  }
  function eligible(manual=false) {
    if (document.hidden || inFlight || isJoined() || dialog?.open || (!manual && (attempted || isDismissed()))) return false;
    if (document.querySelector('dialog[open],#vq-cart-drawer:not([hidden]),#vq-demo-modal:not([hidden]),[aria-modal="true"]:not([hidden])')) return false;
    const active=document.activeElement;
    if (!manual && active && (active.matches('input,textarea,select') || active.isContentEditable)) return false;
    return true;
  }
  function close() { if(dialog?.open) dialog.close(); }
  function show(manual=false) {
    if(!eligible(manual)) return false;
    if (!document.createElement('dialog').showModal) return false;
    attempted=true; previous=document.activeElement;
    dialog=document.createElement('dialog');dialog.id='vq-welcome-popup';dialog.setAttribute('aria-labelledby','vqw-title');
    dialog.innerHTML='<div class="vqw-inner"><button class="vqw-close" type="button" aria-label="Close offer">×</button><div class="vqw-entry"><img class="vqw-logo" src="/assets/velq-bag-wordmark-20261031.svg" alt="Velq" width="455" height="230"><h2 id="vqw-title" class="vqw-value" tabindex="-1">10% OFF</h2><p class="vqw-sub">Your first Velq order.</p><p class="vqw-intro">A little something to get you started.</p><form class="vqw-form"><label class="vqw-label" for="vqw-email">Email address</label><input type="email" id="vqw-email" name="email" autocomplete="email" autocapitalize="none" spellcheck="false" required maxlength="254" placeholder="Email address"><button class="vqw-cta" type="submit">Get my 10% off</button><p class="vqw-error" role="status" aria-live="polite"></p><p class="vqw-terms">By signing up, you agree to receive Velq marketing emails. Unsubscribe anytime. <a href="/privacy/" target="_blank" rel="noopener">Privacy policy</a>.</p><p class="vqw-terms vqw-restrictions">First one-time order only. Cannot be combined with other product or order discounts.</p></form><button class="vqw-skip" type="button">No thanks, keep shopping</button></div><div class="vqw-success" hidden><h2 tabindex="-1">Your 10% off is saved!</h2><div class="vqw-code">VELQ10</div><p>Your code will be automatically applied to your eligible first one-time order at checkout. Check your inbox to confirm your email.</p><button class="vqw-copy" type="button">Copy code</button><button class="vqw-cta vqw-shop" type="button">Continue shopping</button></div></div>';
    document.body.append(dialog);
    const form=dialog.querySelector('form'),input=form.elements.email,button=form.querySelector('button[type=submit]'),feedback=form.querySelector('.vqw-error');
    dialog.querySelector('.vqw-close').onclick=close;dialog.querySelector('.vqw-skip').onclick=close;
    dialog.addEventListener('click',e=>{if(e.target===dialog)close()});
    dialog.addEventListener('close',()=>{
      dismiss();document.documentElement.classList.remove('vqw-open');dialog.remove();dialog=null;syncTeaser();
      if(previous?.isConnected&&!previous.closest('[hidden]'))previous.focus({preventScroll:true});
    });
    dialog.querySelector('.vqw-copy').onclick=async e=>{try{await navigator.clipboard.writeText(code);e.target.textContent='Copied!'}catch{e.target.textContent='Use VELQ10 at checkout'}};
    dialog.querySelector('.vqw-shop').onclick=()=>{close();document.getElementById('vqs-once')?.click();document.getElementById('velq-checkout')?.scrollIntoView({block:'start',behavior:'instant'})};
    form.addEventListener('submit',async e=>{
      e.preventDefault(); if(inFlight||!form.reportValidity())return;
      inFlight=true;button.disabled=true;button.textContent='Submitting…';feedback.textContent='';
      const email=input.value.trim();
      const body={data:{type:'subscription',attributes:{custom_source:'Velq Welcome 10% Popup',profile:{data:{type:'profile',attributes:{email,subscriptions:{email:{marketing:{consent:'SUBSCRIBED'}}}}}}},relationships:{list:{data:{type:'list',id:listId}}}}};
      try {
        const res=await fetch('https://a.klaviyo.com/client/subscriptions?company_id='+company,{method:'POST',headers:{'Content-Type':'application/vnd.api+json','Accept':'application/vnd.api+json',revision:'2026-10-15'},body:JSON.stringify(body),credentials:'omit',signal:AbortSignal.timeout(12000)});
        if(!res.ok)throw new Error('Signup was not accepted');
        joinedHere=true;write(joinedKey,'1');input.value='';syncTeaser();
        if(dialog?.open){dialog.querySelector('.vqw-entry').hidden=true;dialog.querySelector('.vqw-success').hidden=false;dialog.setAttribute('aria-label','Your 10% off is saved');dialog.removeAttribute('aria-labelledby');dialog.querySelector('.vqw-success h2').focus()}
      } catch { if(dialog?.open)feedback.textContent='We could not save your signup. Please try again.'; }
      finally {inFlight=false;button.disabled=false;button.textContent='Get my 10% off';syncTeaser()}
    });
    document.documentElement.classList.add('vqw-open');dialog.showModal();syncTeaser();dialog.querySelector('#vqw-title').focus({preventScroll:true});
    return true;
  }
  window.addEventListener('storage',e=>{if([joinedKey,dismissedKey,teaserDismissedKey].includes(e.key))syncTeaser()});
  function schedule(){syncTeaser();let tries=0;const poll=()=>{if(show()||attempted||isJoined()||isDismissed()||++tries>=8)return;setTimeout(poll,3000)};setTimeout(poll,8000)}
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',schedule,{once:true});else schedule();
})();
