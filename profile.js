/**
 * Hippocrates — Module 1 (Front Office patient) :
 * validation du profil santé et du formulaire de consultation.
 */
(function () {
    'use strict';

    var today = new Date();
    var todayStr = today.getFullYear() + '-' + ('0' + (today.getMonth() + 1)).slice(-2) + '-' + ('0' + today.getDate()).slice(-2);

    /* ---------- Profil santé ---------- */
    Hipp.bind(document.getElementById('profileForm'), {
        birthdate: function (v) {
            if (v === '') { return 'La date de naissance est obligatoire.'; }
            if (!/^\d{4}-\d{2}-\d{2}$/.test(v)) { return 'Date invalide.'; }
            if (v > todayStr) { return 'La date de naissance ne peut pas être dans le futur.'; }
            var year = parseInt(v.slice(0, 4), 10);
            if (today.getFullYear() - year > 120) { return 'Date de naissance non plausible.'; }
            return '';
        },
        genre: function (v) { return v === '' ? 'Veuillez choisir un genre.' : ''; },
        bloodtype: function (v) { return v === '' ? 'Veuillez choisir un groupe sanguin.' : ''; },
        height_cm: function (v) {
            return v === '' || (/^\d{2,3}$/.test(v) && +v >= 50 && +v <= 250) ? '' : 'Entre 50 et 250 cm.';
        },
        weight_kg: function (v) {
            var n = v.replace(',', '.');
            return v === '' || (/^\d{1,3}(\.\d{1,2})?$/.test(n) && +n >= 2 && +n <= 400) ? '' : 'Entre 2 et 400 kg.';
        }
    });

    /* ---------- Consultation (création / modification) ---------- */
    var consultForm = document.getElementById('consultationForm');
    if (consultForm) {
        var dateInput = consultForm.elements['consultationdate'];
        if (dateInput) {
            var max = new Date();
            max.setFullYear(max.getFullYear() + 1);
            dateInput.min = Hipp.toInputValue(new Date());
            dateInput.max = Hipp.toInputValue(max);
        }

        if (consultForm.hasAttribute('data-requires-profile')) {
            // Pas de profil santé : le bouton reste visible, mais on affiche l'avertissement.
            consultForm.addEventListener('submit', function (event) {
                event.preventDefault();
                var warning = document.getElementById('profileWarning');
                if (warning) { warning.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
                var birthdate = document.getElementById('birthdate');
                if (birthdate) { birthdate.focus({ preventScroll: true }); }
            });
            return;
        }

        Hipp.bind(consultForm, {
            consultationdate: function (v) {
                var date = Hipp.parseDateTime(v);
                if (!date) { return 'Veuillez saisir une date et une heure valides.'; }
                if (date <= new Date()) { return 'La consultation doit être planifiée dans le futur.'; }
                var limit = new Date();
                limit.setFullYear(limit.getFullYear() + 1);
                if (date > limit) { return 'Pas plus d’un an à l’avance.'; }
                return '';
            },
            doctorid: function (v) { return v === '' ? 'Veuillez choisir un médecin.' : ''; }
        });
    }
})();
