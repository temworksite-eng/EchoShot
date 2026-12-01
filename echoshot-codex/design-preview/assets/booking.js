export const packages = [{id:"custom",name:"Custom photobooth request",hours:2,price:null,description:"Describe the setup you need. Details and pricing are confirmed during review."}];
export const statusNames={pending:"Pending review",confirmed:"Confirmed",declined:"Rejected",cancelled:"Cancelled",completed:"Completed"};
export const defaultRules={openingMinute:540,closingMinute:1320,minHours:1,maxHours:5,setupBufferMinutes:0,teardownBufferMinutes:0,blockingStatuses:["pending","confirmed"]};
export function validPhone(value){return typeof value==="string"&&/^\+?[\d\s().-]+$/.test(value)&&/^\d{10,15}$/.test(value.replace(/\D/g,""));}
const partsFormatter=new Intl.DateTimeFormat("en-CA",{timeZone:"Asia/Manila",year:"numeric",month:"2-digit",day:"2-digit",hour:"2-digit",minute:"2-digit",hourCycle:"h23"});
const dateFormatter=new Intl.DateTimeFormat("en-PH",{timeZone:"UTC",weekday:"short",month:"short",day:"numeric",year:"numeric"});
const timeFormatter=new Intl.DateTimeFormat("en-PH",{timeZone:"UTC",hour:"numeric",minute:"2-digit",hour12:true});
export function manilaNow(now=new Date()){const p=Object.fromEntries(partsFormatter.formatToParts(now).map(({type,value})=>[type,value]));return {date:[p.year,p.month,p.day].join("-"),time:[p.hour,p.minute].join(":")};}
export function timeMinutes(time){const [h,m]=time.split(":").map(Number);return h*60+m;}
export function formatTime(minutes){return timeFormatter.format(new Date(minutes*60000)).toUpperCase();}
export function formatDate(key){return dateFormatter.format(new Date(key+"T00:00:00Z"));}
export function formatSchedule({date,time,hours}){const start=timeMinutes(time);return formatDate(date)+" · "+formatTime(start)+" – "+formatTime(start+hours*60);}
export function checkSlot({date,time,hours},records=[],now=new Date(),rules=defaultRules){
rules={...defaultRules,...rules};
if(!date||!time)return {code:"missing",text:"Choose a date and start time to check the schedule."};
const day=new Date(date+"T00:00:00Z");
if(!/^\d{4}-\d{2}-\d{2}$/.test(date)||!Number.isFinite(+day)||day.toISOString().slice(0,10)!==date)return {code:"date",text:"Enter a valid event date."};
if(!/^([01]\d|2[0-3]):[0-5]\d$/.test(time)||!Number.isInteger(hours)||hours<rules.minHours||hours>rules.maxHours)return {code:"time",text:"Choose a valid start time and duration."};
const current=manilaNow(now);
if(date<current.date||(date===current.date&&time<=current.time))return {code:"past",text:"Choose a start time in the future."};
const start=timeMinutes(time)-rules.setupBufferMinutes,end=timeMinutes(time)+hours*60+rules.teardownBufferMinutes;
if(start<rules.openingMinute||end>rules.closingMinute)return {code:"hours",text:"Your session and preparation time must fit within the current booking window."};
if(records.some(r=>r.date===date&&rules.blockingStatuses.includes(r.status)&&start<timeMinutes(r.time)+r.hours*60+rules.teardownBufferMinutes&&end>timeMinutes(r.time)-rules.setupBufferMinutes))return {code:"conflict",text:"This time overlaps an existing booking. Try another schedule."};
return {code:"ok",text:"The entered schedule is valid. Checking availability is still required."};
}
