/* One language picker for the current details page and legacy offer list. */
window.downloadOfferInLanguage = async function(idOffer, settings) {
    const allowed = {fr:'Français',nl:'Nederlands',en:'English',pl:'Polski',it:'Italiano'};
    const result = await Swal.fire({title:settings.title,text:settings.help,input:'select',inputOptions:allowed,
        inputValue:Object.hasOwn(allowed,settings.language)?settings.language:'fr',showCancelButton:true,
        confirmButtonText:settings.download,cancelButtonText:settings.cancel,confirmButtonColor:'#8d1d2c'});
    if (!result.isConfirmed || !Object.hasOwn(allowed,result.value)) return;
    await downloadPdf(`/ajax/offers/${Number(idOffer)}/document`,{lang:result.value},`offer_${Number(idOffer)}.pdf`);
};
