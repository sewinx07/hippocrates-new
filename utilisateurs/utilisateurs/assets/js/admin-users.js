/**
 * Hippocrates — Module 1 (Back Office admin) :
 * validation du formulaire de création + filtre par rôle et recherche dans la liste des utilisateurs.
 */
(function () {
    'use strict';

    Hipp.bind(document.getElementById('createUserForm'), {
        username: function (v) {
            return /^[A-Za-z0-9_]{3,30}$/.test(v.trim()) ? '' : '3 à 30 caractères : lettres, chiffres ou tirets bas.';
        },
        email: function (v) { return Hipp.isEmail(v.trim()) ? '' : 'Adresse e-mail invalide.'; },
        password: function (v) {
            return Hipp.isStrongPassword(v) ? '' : '8 caractères minimum, avec majuscule, minuscule et chiffre.';
        },
        role: function (v) { return v === 'user' || v === 'professionnel' ? '' : 'Choisissez patient ou professionnel.'; }
    });

    var rows = document.querySelectorAll('#usersTable tbody tr[data-role]');
    var search = document.getElementById('userSearch');
    var buttons = document.querySelectorAll('[data-filter-role]');
    var empty = document.getElementById('usersNoResult');
    var currentRole = 'all';

    function apply() {
        var q = search ? search.value.trim().toLowerCase() : '';
        var visible = 0;
        Array.prototype.forEach.call(rows, function (row) {
            var okRole = currentRole === 'all' || row.getAttribute('data-role') === currentRole;
            var okText = q === '' || row.getAttribute('data-search').indexOf(q) !== -1;
            row.hidden = !(okRole && okText);
            if (okRole && okText) { visible++; }
        });
        if (empty) { empty.hidden = visible !== 0 || rows.length === 0; }
    }

    Array.prototype.forEach.call(buttons, function (btn) {
        btn.addEventListener('click', function () {
            currentRole = btn.getAttribute('data-filter-role');
            Array.prototype.forEach.call(buttons, function (b) {
                b.classList.toggle('btn-primary', b === btn);
                b.classList.toggle('btn-outline', b !== btn);
            });
            apply();
        });
    });
    if (search) { search.addEventListener('input', apply); }
})();
