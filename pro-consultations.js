/**
 * Hippocrates — Module 1 (Espace professionnel) :
 * validation du formulaire de consultation, aperçu des infos patient et recherche dans le tableau.
 */
(function () {
    'use strict';

    var GENRES = { female: 'Femme', male: 'Homme' };

    function ageFrom(birthdate) {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(birthdate)) { return null; }
        var b = new Date(birthdate);
        var now = new Date();
        var age = now.getFullYear() - b.getFullYear();
        var m = now.getMonth() - b.getMonth();
        if (m < 0 || (m === 0 && now.getDate() < b.getDate())) { age--; }
        return age;
    }

    var form = document.getElementById('proConsultationForm');
    if (form) {
        var isEdit = form.getAttribute('data-mode') === 'edit';
        var prescription = form.elements['prescription'];
        var counter = document.getElementById('prescriptionCount');

        function updateCounter() {
            if (prescription && counter) { counter.textContent = prescription.value.length + ' / 3000'; }
        }
        if (prescription) {
            prescription.addEventListener('input', updateCounter);
            updateCounter();
        }

        var rules = {
            consultationdate: function (v) {
                var date = Hipp.parseDateTime(v);
                if (!date) { return 'Veuillez saisir une date et une heure valides.'; }
                var min = new Date(); min.setFullYear(min.getFullYear() - 5);
                var max = new Date(); max.setFullYear(max.getFullYear() + 1);
                if (date < min || date > max) { return 'Date comprise entre les 5 dernières années et l’année à venir.'; }
                return '';
            },
            prescription: function (v, f) {
                if (v.length > 3000) { return '3000 caractères maximum.'; }
                var date = Hipp.parseDateTime(f.elements['consultationdate'].value);
                if (v.trim() !== '' && date && date > new Date()) {
                    return 'Une prescription ne peut être saisie qu’à partir de l’heure de la consultation.';
                }
                return '';
            }
        };
        if (!isEdit) {
            rules.healthcareprofileid = function (v) { return v === '' ? 'Veuillez sélectionner un patient.' : ''; };
        }
        Hipp.bind(form, rules);

        // Aperçu des informations du patient sélectionné (data-* des <option>)
        var select = form.elements['healthcareprofileid'];
        var preview = document.getElementById('patientPreview');
        if (select && preview && select.tagName === 'SELECT') {
            function showPatient() {
                var opt = select.options[select.selectedIndex];
                if (!opt || !opt.value) {
                    preview.textContent = 'Sélectionnez un patient pour voir ses informations.';
                    return;
                }
                var age = ageFrom(opt.getAttribute('data-birthdate') || '');
                preview.textContent = 'E-mail : ' + opt.getAttribute('data-email') +
                    ' · Âge : ' + (age === null ? '—' : age + ' ans') +
                    ' · Genre : ' + (GENRES[opt.getAttribute('data-genre')] || '—') +
                    ' · Groupe sanguin : ' + (opt.getAttribute('data-blood') || '—');
            }
            select.addEventListener('change', showPatient);
            showPatient();
        }
    }

    // Recherche instantanée dans la liste des consultations
    var search = document.getElementById('consultationSearch');
    var rows = document.querySelectorAll('#consultationsTable tbody tr[data-search]');
    var empty = document.getElementById('consultationsNoResult');
    if (search) {
        search.addEventListener('input', function () {
            var q = search.value.trim().toLowerCase();
            var visible = 0;
            Array.prototype.forEach.call(rows, function (row) {
                var match = q === '' || row.getAttribute('data-search').indexOf(q) !== -1;
                row.hidden = !match;
                if (match) { visible++; }
            });
            if (empty) { empty.hidden = visible !== 0 || rows.length === 0; }
        });
    }
})();
