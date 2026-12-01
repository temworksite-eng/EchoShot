for(const form of document.querySelectorAll(".portal-edit")){
const select=form.elements.packageId;if(!select)continue;const field=form.querySelector("[data-custom-details]");
function update(){const custom=select.value==="custom";if(field)field.hidden=!custom;if(form.elements.customDetails)form.elements.customDetails.required=custom;}
select.addEventListener("change",update);update();
}
