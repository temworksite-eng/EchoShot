import {checkSlot,formatSchedule,formatTime,timeMinutes,validPhone,manilaNow} from "./booking.js";
import {bookingRequest} from "./booking-request.js";
const form=document.querySelector("#booking-form");
if(form){
const $=s=>document.querySelector(s),fields=form.elements,stages=[...form.querySelectorAll("[data-stage]")],steps=[...document.querySelectorAll("[data-go-step]")];
const next=$("#wizard-next"),back=$("#wizard-back"),rules={openingMinute:Number(form.dataset.openingMinute),closingMinute:Number(form.dataset.closingMinute),minHours:Number(form.dataset.minHours),maxHours:Number(form.dataset.maxHours),setupBufferMinutes:Number(form.dataset.setupBufferMinutes||0),teardownBufferMinutes:Number(form.dataset.teardownBufferMinutes||0)};
const overview=document.querySelector("[data-booking-overview]");
if(overview){
  const wide=window.matchMedia("(min-width: 801px)");
  const fitOverview=()=>{overview.open=wide.matches;};
  fitOverview();
  wide.addEventListener("change",fitOverview);
}
let stage=1,busy=false,availabilityKey="",lookupSequence=0;
const escape=s=>String(s).replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
function data(){return {packageId:"custom",eventType:fields.eventType.value,venue:fields.venue.value.trim(),date:fields.eventDate.value,time:fields.startTime.value,hours:Number(fields.duration.value),customDetails:fields.customDetails.value.trim()};}
function error(message="",field=null){$("#form-error").textContent=message;$("#form-error").hidden=!message;form.querySelectorAll('[aria-invalid="true"]').forEach(x=>x.removeAttribute("aria-invalid"));if(field){field.setAttribute("aria-invalid","true");field.focus();}}
function availability(result){const node=$("#availability");node.textContent=result.text;node.dataset.state=result.code;node.classList.toggle("is-ok",result.code==="ok");}
function summary(){
const d=data();let schedule="To be added";if(checkSlot(d,[],new Date(),rules).code==="ok")schedule=formatSchedule(d);
$("#end-time").textContent=d.time&&timeMinutes(d.time)+d.hours*60<=1440?formatTime(timeMinutes(d.time)+d.hours*60):"Choose a start time";
const rows=[["Occasion",d.eventType||"Choose your event"],["Duration",d.hours+(d.hours===1?" hour":" hours")],["Schedule",schedule],["Venue",d.venue||"To be added"]];
const markup=rows.map(([k,v])=>"<div><dt>"+escape(k)+"</dt><dd>"+escape(v)+"</dd></div>").join("");
$("#booking-summary").innerHTML=markup+"<div><dt>Pricing</dt><dd>Confirmed after review</dd></div>";$("#review-details").innerHTML="<dl class='record-details'>"+markup+"<div class='wide'><dt>Photo setup</dt><dd>"+escape(d.customDetails||"To be added")+"</dd></div></dl>";
}
async function checkAvailability(){
const d=data(),local=checkSlot(d,[],new Date(),rules);if(local.code!=="ok"){lookupSequence++;availability(local);return local;}
const sequence=++lookupSequence;availability({code:"loading",text:"Checking the booking schedule…"});
try{const result=await bookingRequest("booking-api.php?"+new URLSearchParams({date:d.date,time:d.time,hours:String(d.hours)}));if(sequence===lookupSequence)availability(result);return result;}
catch(e){const result={code:"error",text:e.message};if(sequence===lookupSequence)availability(result);return result;}
}
function update(){summary();fields.eventDate.min=manilaNow().date;const d=data(),toInput=m=>String(Math.floor(m/60)).padStart(2,"0")+":"+String(m%60).padStart(2,"0");fields.startTime.min=toInput(rules.openingMinute+rules.setupBufferMinutes);fields.startTime.max=toInput(Math.max(0,rules.closingMinute-d.hours*60-rules.teardownBufferMinutes));const key=[d.date,d.time,d.hours].join("|");if(key!==availabilityKey){availabilityKey=key;void checkAvailability();}}
function showStage(value,focus=true){stage=value;error();stages.forEach(x=>x.hidden=Number(x.dataset.stage)!==stage);steps.forEach(x=>{const n=Number(x.dataset.goStep);x.disabled=n>stage||busy;if(n===stage)x.setAttribute("aria-current","step");else x.removeAttribute("aria-current");});back.hidden=stage===1;next.textContent=["Continue to date & venue","Continue to review","Send booking request"][stage-1];summary();if(focus)stages[stage-1].querySelector("h3").focus();}
async function validate(){
const controls=[...stages[stage-1].querySelectorAll("input,select,textarea")],invalid=controls.find(x=>!x.disabled&&!x.checkValidity());
if(invalid){error(invalid.validationMessage,invalid);return false;}
if(stage===1&&!fields.customDetails.value.trim()){error("Tell us about the setup you need.",fields.customDetails);return false;}
if(stage===2){
  if(!fields.venue.value.trim()){error("Enter the event venue or location.",fields.venue);return false;}
  const lookup=checkAvailability();
  const sequence=lookupSequence;
  const result=await lookup;
  if(sequence!==lookupSequence){
    error("The schedule changed. Check the updated date and time before continuing.");
    return false;
  }
  if(!fields.venue.value.trim()){error("Enter the event venue or location.",fields.venue);return false;}
  if(result.code!=="ok"){error(result.text,["past","date"].includes(result.code)?fields.eventDate:fields.startTime);return false;}
}
if(stage===3){if(!fields.fullName.value.trim()){error("Enter your full name.",fields.fullName);return false;}if(!validPhone(fields.phone.value.trim())){error("Enter a mobile number with 10 to 15 digits.",fields.phone);return false;}}
return true;
}
form.noValidate=true;form.addEventListener("input",()=>{error();update();});form.addEventListener("change",update);
form.addEventListener("submit",async event=>{
event.preventDefault();if(busy)return;busy=true;next.disabled=true;back.disabled=true;steps.forEach(x=>x.disabled=true);
try{if(!await validate())return;if(stage<3){showStage(stage+1);return;}next.textContent="Sending your request…";
const result=await bookingRequest("booking-api.php",{...data(),fullName:fields.fullName.value.trim(),phone:fields.phone.value.trim(),notes:fields.notes.value.trim()});
if(typeof result.reference!=="string"||!/^ESH-[A-F0-9]{12}$/.test(result.reference))throw new Error("We could not verify the response. Check My bookings before submitting again.");
form.hidden=true;document.querySelector(".stepper").hidden=true;$("#confirmation-code").textContent=result.reference;$("#confirmation-track").href="customer.php?reference="+encodeURIComponent(result.reference);$("#confirmation").hidden=false;$("#confirmation h3").focus();
}catch(e){error(e.message);}finally{busy=false;next.disabled=false;back.disabled=false;steps.forEach(x=>x.disabled=Number(x.dataset.goStep)>stage);next.textContent=["Continue to date & venue","Continue to review","Send booking request"][stage-1];}
});
back.addEventListener("click",()=>{if(!busy&&stage>1)showStage(stage-1);});
steps.forEach(x=>x.addEventListener("click",()=>{if(!busy&&Number(x.dataset.goStep)<stage)showStage(Number(x.dataset.goStep));}));
$("#new-request").addEventListener("click",()=>{form.reset();$("#confirmation").hidden=true;form.hidden=false;document.querySelector(".stepper").hidden=false;availabilityKey="";showStage(1);update();});
showStage(1,false);update();
}
