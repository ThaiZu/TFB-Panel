/* Language picker shared by commercial PDF downloads. */
window.downloadPdfInLanguage = async function(url, filename, settings) {
    const allowed = {fr:'Français',nl:'Nederlands',en:'English',pl:'Polski',it:'Italiano'};
    const result = await Swal.fire({title:settings.title,text:settings.help,input:'select',inputOptions:allowed,
        inputValue:Object.hasOwn(allowed,settings.language)?settings.language:'fr',showCancelButton:true,
        confirmButtonText:settings.download,cancelButtonText:settings.cancel,confirmButtonColor:'#8d1d2c'});
    if (!result.isConfirmed || !Object.hasOwn(allowed,result.value)) return;
    await downloadPdf(url, {lang: result.value}, filename);
};

window.downloadOfferInLanguage = function(idOffer, settings) {
    const id = Number(idOffer);
    return window.downloadPdfInLanguage(`/ajax/offers/${id}/document`, `offer_${id}.pdf`, settings);
};
