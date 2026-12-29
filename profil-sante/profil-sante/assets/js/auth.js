/** Hippocrates — validation des formulaires de connexion et d'inscription. */
(function () {
    'use strict';

    Hipp.bind(document.getElementById('loginForm'), {
        login: function (v) { return v.trim() === '' ? 'Veuillez saisir votre identifiant.' : ''; },
        password: function (v) { return v === '' ? 'Veuillez saisir votre mot de passe.' : ''; }
    });

    Hipp.bind(document.getElementById('registerForm'), {
        username: function (v) {
            return /^[A-Za-z0-9_]{3,30}$/.test(v.trim()) ? '' : '3 à 30 caractères : lettres, chiffres ou tirets bas.';
        },
        email: function (v) { return Hipp.isEmail(v.trim()) ? '' : 'Adresse e-mail invalide.'; },
        password: function (v) {
            return Hipp.isStrongPassword(v) ? '' : '8 caractères minimum, avec majuscule, minuscule et chiffre.';
        },
        confirm_password: function (v, form) {
            return v === form.elements['password'].value ? '' : 'Les mots de passe ne correspondent pas.';
        }
    });
})();
