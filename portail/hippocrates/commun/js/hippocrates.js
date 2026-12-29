/* Hippocrates : comportements communs (confirmation, messages, double envoi). Aucune règle métier ici. */
(function () {
    'use strict';
    function tous(s) { return Array.prototype.slice.call(document.querySelectorAll(s)); }

    // <form data-confirm="Question ?"> : demande confirmation avant l'envoi.
    document.addEventListener('submit', function (e) {
        var form = e.target;
        var question = form.getAttribute('data-confirm');
        if (question && !window.confirm(question)) { e.preventDefault(); e.stopImmediatePropagation(); return; }
    }, true);

    // Bloque un second envoi pendant que le premier part (téléchargements exclus).
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (e.defaultPrevented || form.hasAttribute('data-telechargement')) { return; }
        if (form.dataset.envoi === '1') { e.preventDefault(); return; }
        form.dataset.envoi = '1';
    });
    window.addEventListener('pageshow', function () { tous('form').forEach(function (f) { delete f.dataset.envoi; }); });

    // Messages en haut à droite.
    tous('[data-toast]').forEach(function (t, i) {
        function fermer() { t.remove(); }
        var b = t.querySelector('[data-toast-close]');
        if (b) { b.addEventListener('click', fermer); }
        setTimeout(fermer, 7000 + i * 400);
    });

    // Ferme le menu du compte quand on clique ailleurs.
    document.addEventListener('click', function (e) {
        tous('details.account[open]').forEach(function (d) { if (!d.contains(e.target)) { d.removeAttribute('open'); } });
    });
})();
