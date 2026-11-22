(()=>{
'use strict';
const form=document.querySelector('[data-otp-resend]');if(!form)return;
const button=form.querySelector('[data-otp-resend-button]');
const timer=form.querySelector('[data-otp-timer]');
const deadline=Number(form.dataset.nextAt||0)*1000;
const sends=Number(form.dataset.count||0);
function update(){
  const seconds=Math.max(0,Math.ceil((deadline-Date.now())/1000));
  const mm=String(Math.floor(seconds/60)).padStart(2,'0');
  const ss=String(seconds%60).padStart(2,'0');
  if(button)button.disabled=seconds>0;
  if(timer)timer.textContent=seconds>0?(sends>=3?'Send limit reached. Try again in ':'Resend available in ')+`${mm}:${ss}`:'You may request another code.';
}
update();setInterval(update,1000);
})();
