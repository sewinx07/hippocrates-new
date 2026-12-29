/**
 * Hippocrates — utilitaires de validation côté client (chargé sur toutes les pages du module).
 * La validation JS améliore l'ergonomie ; la validation PHP côté serveur reste la référence.
 */
(function (global) {
    'use strict';

    var Hipp = {};

    /** Affiche (ou efface) le message d'erreur d'un champ : <span data-error-for="nom"> */
    Hipp.setError = function (form, name, message) {
        var span = form.querySelector('[data-error-for="' + name + '"]');
        var field = form.elements[name];
        if (span) {
            span.textContent = message || '';
        }
        if (field && field.classList) {
            field.classList.toggle('input-invalid', !!message);
        }
    };

    /** Valide tous les champs d'un objet de règles { nomChamp: function(valeur, form) -> message } */
    Hipp.validate = function (form, rules) {
        var ok = true;
        var firstInvalid = null;
        Object.keys(rules).forEach(function (name) {
            var field = form.elements[name];
            var value = field ? String(field.value) : '';
            var message = rules[name](value, form) || '';
            Hipp.setError(form, name, message);
            if (message) {
                ok = false;
                if (!firstInvalid && field) {
                    firstInvalid = field;
                }
            }
        });
        if (firstInvalid && typeof firstInvalid.focus === 'function') {
            firstInvalid.focus();
        }
        return ok;
    };

    /** Branche les règles sur un formulaire : validation à l'envoi + à la sortie de chaque champ. */
    Hipp.bind = function (form, rules) {
        if (!form) {
            return;
        }
        form.addEventListener('submit', function (event) {
            if (!Hipp.validate(form, rules)) {
                event.preventDefault();
            }
        });
        Object.keys(rules).forEach(function (name) {
            var field = form.elements[name];
            if (field && typeof field.addEventListener === 'function') {
                field.addEventListener('blur', function () {
                    Hipp.setError(form, name, rules[name](String(field.value), form) || '');
                });
            }
        });
    };

    Hipp.isEmail = function (value) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
    };

    Hipp.isStrongPassword = function (value) {
        return /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/.test(value);
    };

    /** Convertit la valeur d'un <input type="datetime-local"> en objet Date (ou null). */
    Hipp.parseDateTime = function (value) {
        if (!/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/.test(value)) {
            return null;
        }
        var date = new Date(value);
        return isNaN(date.getTime()) ? null : date;
    };

    /** Date locale au format attendu par l'attribut min/max de datetime-local. */
    Hipp.toInputValue = function (date) {
        function pad(n) { return n < 10 ? '0' + n : String(n); }
        return date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate()) +
            'T' + pad(date.getHours()) + ':' + pad(date.getMinutes());
    };

    global.Hipp = Hipp;
})(window);
