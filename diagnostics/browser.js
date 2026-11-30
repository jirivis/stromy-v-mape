/* Only enabled for the system administrator; no query strings or user data. */
(function(){
 'use strict';const token=document.currentScript?.dataset.token;if(!token||!window.PerformanceObserver)return;
 let rows=[],sent=0;
 function capture(e){
  if(sent+rows.length>=300)return;
  let u;try{u=new URL(e.name);}catch{return;}
  if(u.origin!==location.origin||u.pathname.startsWith('/diagnostics/'))return;
  rows.push({route:u.pathname,ms:Math.round(e.duration),ttfb:Math.round(e.responseStart-e.startTime)});
 }
 const observer=new PerformanceObserver(list=>list.getEntries().forEach(capture));
 try{observer.observe({type:'resource',buffered:true});}catch{return;}
 function flush(){if(!rows.length)return;const batch=rows.splice(0,30);sent+=batch.length;
  fetch('/diagnostics/collect.php',{method:'POST',credentials:'same-origin',keepalive:true,headers:{'Content-Type':'application/json'},body:JSON.stringify({token,rows:batch})}).catch(()=>{});
 }
 window.addEventListener('load',()=>{performance.getEntriesByType('navigation').forEach(capture);flush();});
 const timer=setInterval(()=>{flush();if(sent>=300){clearInterval(timer);observer.disconnect();}},10000);
 document.addEventListener('visibilitychange',()=>{if(document.visibilityState==='hidden')flush();});
}());
