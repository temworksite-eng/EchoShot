export async function bookingRequest(path,payload){
const controller=new AbortController(),timer=setTimeout(()=>controller.abort(),15000);
try{const headers={Accept:"application/json"},options={method:payload?"POST":"GET",cache:"no-store",credentials:"same-origin",headers,signal:controller.signal};
if(payload){headers["Content-Type"]="application/json";headers["X-EchoShot-CSRF"]=document.querySelector('meta[name="echoshot-csrf"]')?.content||"";options.body=JSON.stringify(payload);}
const response=await fetch(path,options),result=await response.json().catch(()=>null);
if(!response.ok||!result||typeof result!=="object")throw new Error(result?.error||"We couldn't complete the request. Please try again.");return result;
}catch(error){if(error.name==="AbortError")throw new Error(payload?"The response took too long. Check My bookings before submitting again.":"The schedule is taking too long to load. Please try again.");if(error instanceof TypeError)throw new Error("We couldn't reach EchoShot. Check your connection and try again.");throw error;}finally{clearTimeout(timer);}
}
