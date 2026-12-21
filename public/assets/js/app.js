/**
 * Scripts de l'application Touche pas au klaxon.
 *
 * 1. Fenêtre modale de détails d'un trajet : les informations sont portées par
 *    les attributs data-* du bouton « œil » et injectées dans la modale.
 * 2. Confirmation avant les suppressions : tout formulaire portant l'attribut
 *    data-confirm="message" demande une confirmation avant envoi.
 */
(function () {
  'use strict';

  var modal = document.getElementById('trajetModal');
  if (modal) {
    modal.addEventListener('show.bs.modal', function (event) {
      var button = event.relatedTarget;
      if (!button) {
        return;
      }
      ['auteur', 'telephone', 'email', 'places'].forEach(function (field) {
        var target = modal.querySelector('[data-field="' + field + '"]');
        if (target) {
          // textContent (et non innerHTML) : aucune injection HTML possible.
          target.textContent = button.getAttribute('data-' + field) || '';
        }
      });
    });
  }

  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!window.confirm(form.getAttribute('data-confirm'))) {
        event.preventDefault();
      }
    });
  });
})();
