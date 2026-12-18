// MyMed - petits scripts (pas de framework)

document.addEventListener('DOMContentLoaded', function () {

    // bouton "Utiliser ma position" (message 13 du diagramme : partagerPosition)
    var btnPosition = document.getElementById('btn-position');
    if (btnPosition) {
        btnPosition.addEventListener('click', function () {
            var etat = document.getElementById('etat-position');
            if (!navigator.geolocation) {
                etat.textContent = "Ton navigateur ne gère pas la géolocalisation.";
                return;
            }
            etat.textContent = 'Recherche de ta position...';
            navigator.geolocation.getCurrentPosition(function (pos) {
                document.getElementById('lat').value = pos.coords.latitude.toFixed(6);
                document.getElementById('lng').value = pos.coords.longitude.toFixed(6);
                etat.textContent = 'Position enregistrée.';
            }, function () {
                etat.textContent = "Position refusée ou indisponible, tu peux saisir l'adresse à la main.";
            });
        });
    }

    // confirmation avant les actions qui ne se défont pas
    document.querySelectorAll('form[data-confirmer]').forEach(function (f) {
        f.addEventListener('submit', function (ev) {
            if (!confirm(f.getAttribute('data-confirmer'))) ev.preventDefault();
        });
    });
});
