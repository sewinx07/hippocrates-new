/*
 * assets/js/validation.js - contrôle de saisie côté client (Input Validation, JavaScript).
 * ATTENTION : cette validation améliore l'ergonomie ; la validation SERVEUR (classe Validator)
 * reste obligatoire et fait foi.
 *
 * Utilisation : <form method="post" novalidate data-validate> puis, sur les champs :
 *   required, minlength, maxlength, min, max, pattern, type="email|number|date|datetime-local|tel"
 *   data-message="message personnalisé"         (remplace le message par défaut)
 *   data-match="#password"                       (doit être identique à un autre champ)
 *   data-password-policy                         (8+ caractères, une majuscule, une minuscule, un chiffre)
 *   data-future                                  (date/heure strictement dans le futur)
 *   data-not-future                              (date non postérieure à aujourd'hui)
 */
(function () {
    'use strict';

    function message(field) {
        var v = field.validity;
        var custom = field.getAttribute('data-message');
        if (custom && !v.valid) { return custom; }
        if (v.customError) { return field.validationMessage; }
        if (v.valueMissing) { return 'Ce champ est obligatoire.'; }
        if (v.typeMismatch) {
            return field.type === 'email' ? 'Adresse e-mail invalide.' : 'Format invalide.';
        }
        if (v.tooShort) { return 'Minimum ' + field.minLength + ' caractères.'; }
        if (v.tooLong) { return 'Maximum ' + field.maxLength + ' caractères.'; }
        if (v.patternMismatch) { return field.getAttribute('title') || 'Format invalide.'; }
        if (v.rangeUnderflow) { return 'Valeur trop petite (minimum ' + field.min + ').'; }
        if (v.rangeOverflow) { return 'Valeur trop grande (maximum ' + field.max + ').'; }
        if (v.badInput || v.stepMismatch) { return 'Valeur invalide.'; }
        return field.validationMessage;
    }

    function customRules(field) {
        field.setCustomValidity('');
        var value = field.value;
        if (value === '') { return; }

        if (field.hasAttribute('data-password-policy')) {
            if (value.length < 8 || !/[a-z]/.test(value) || !/[A-Z]/.test(value) || !/\d/.test(value)) {
                field.setCustomValidity('Au moins 8 caractères, une majuscule, une minuscule et un chiffre.');
                return;
            }
        }
        var matchSel = field.getAttribute('data-match');
        if (matchSel) {
            var other = document.querySelector(matchSel);
            if (other && other.value !== value) {
                field.setCustomValidity('Les deux valeurs ne correspondent pas.');
                return;
            }
        }
        if (field.hasAttribute('data-future') && new Date(value) <= new Date()) {
            field.setCustomValidity('La date doit être dans le futur.');
            return;
        }
        if (field.hasAttribute('data-not-future') && new Date(value) > new Date()) {
            field.setCustomValidity('La date ne peut pas être dans le futur.');
        }
    }

    function feedbackFor(field) {
        var next = field.nextElementSibling;
        while (next && !next.classList.contains('field-error')) {
            next = next.nextElementSibling;
        }
        if (!next) {
            next = document.createElement('div');
            next.className = 'field-error';
            field.parentNode.insertBefore(next, field.nextSibling);
        }
        return next;
    }

    function check(field) {
        if (field.disabled || field.type === 'hidden' || field.type === 'submit') { return true; }
        customRules(field);
        var ok = field.checkValidity();
        field.classList.toggle('input-invalid', !ok);
        if (!ok) { feedbackFor(field).textContent = message(field); } else if (field.parentNode.querySelector('.field-error')) { feedbackFor(field).textContent = ''; }
        return ok;
    }

    document.querySelectorAll('form[data-validate]').forEach(function (form) {
        var fields = form.querySelectorAll('input, select, textarea');
        var submitted = false;

        form.addEventListener('submit', function (e) {
            submitted = true;
            var allOk = true;
            fields.forEach(function (f) { if (!check(f)) { allOk = false; } });
            if (!allOk) {
                e.preventDefault();
                e.stopImmediatePropagation();
                var first = form.querySelector('.input-invalid');
                if (first) { first.focus(); }
            }
        }, true);

        fields.forEach(function (f) {
            f.addEventListener('input', function () { if (submitted) { check(f); } });
            f.addEventListener('blur', function () { if (f.value !== '' || submitted) { check(f); } });
        });
    });
})();
