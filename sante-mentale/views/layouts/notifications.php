<?php
declare(strict_types=1);

/**
 * Notifications en popups (haut à droite).
 *
 * Inclus par les deux layouts. Interroge périodiquement le journal d'activité
 * et affiche les nouvelles entrées sous forme de cartes premium empilées en
 * haut à droite. L'administrateur voit toute l'activité, un utilisateur voit
 * les actions qui le concernent.
 *
 * Les notifications déjà affichées sont mémorisées dans le navigateur
 * (localStorage) afin de ne pas réapparaître à chaque page.
 */

if (empty($_SESSION['user_id'])) {
    return;
}

$notifConf = [
    'endpoint'     => 'index.php?action=mh_notifications',
    'readEndpoint' => 'index.php?action=mh_notifications_read',
    'csrf'         => (string)($csrfToken ?? ''),
    'pollMs'       => 20000,
    'userId'       => (int)$_SESSION['user_id'],
];
?>
<script>
window.HIPPOCRATES_NOTIF = <?= json_encode($notifConf, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
(function () {
    var cfg = window.HIPPOCRATES_NOTIF || null;
    if (!cfg) { return; }

    // Partager la pile des toasts existants pour éviter tout chevauchement.
    var root = document.getElementById('toast-wrap');
    if (!root) {
        root = document.createElement('div');
        root.className = 'toast-wrap';
        root.id = 'toast-wrap';
        root.setAttribute('aria-live', 'polite');
        root.setAttribute('aria-label', 'Notifications');
        document.body.appendChild(root);
    }

    var TITLES = {
        mood: {
            create: 'Humeur enregistrée',
            update: 'Humeur modifiée',
            delete: 'Humeur supprimée'
        },
        exercise: {
            create: 'Exercice créé',
            update: 'Exercice modifié',
            delete: 'Exercice supprimé'
        }
    };

    var ACTIONS = {
        create: { icon: '&#10003;', label: 'créé' },
        update: { icon: '&#9998;', label: 'modifié' },
        delete: { icon: '&#10005;', label: 'supprimé' }
    };

    var MAX_VISIBLE = 3;
    var LIFE_MS     = 9000;
    var storageKey  = 'mh_notif_last_' + (cfg.userId || 0);
    var seenIds     = {};
    var lastSeen    = readLastSeen();
    var firstRun    = lastSeen === null;

    function readLastSeen() {
        try {
            var value = window.localStorage.getItem(storageKey);
            if (value === null) { return null; }
            var parsed = parseInt(value, 10);
            return isNaN(parsed) ? null : parsed;
        } catch (error) {
            return null;
        }
    }

    function storeLastSeen(value) {
        try { window.localStorage.setItem(storageKey, String(value)); } catch (error) {}
    }

    function dismiss(card) {
        if (!card || card.classList.contains('is-leaving')) { return; }
        card.classList.add('is-leaving');
        window.setTimeout(function () {
            if (card.parentNode) { card.parentNode.removeChild(card); }
        }, 300);
    }

    function armAutoDismiss(card) {
        var remaining = LIFE_MS;
        var startedAt = Date.now();
        var timer = null;

        function schedule() {
            startedAt = Date.now();
            timer = window.setTimeout(function () { dismiss(card); }, remaining);
        }

        function pause() {
            if (timer === null) { return; }
            window.clearTimeout(timer);
            timer = null;
            remaining = Math.max(1200, remaining - (Date.now() - startedAt));
            card.classList.add('is-paused');
        }

        function resume() {
            if (timer !== null) { return; }
            card.classList.remove('is-paused');
            schedule();
        }

        card.addEventListener('mouseenter', pause);
        card.addEventListener('mouseleave', resume);
        card.addEventListener('focusin', pause);
        card.addEventListener('focusout', resume);
        schedule();
    }

    function buildTitle(item) {
        var byEntity = TITLES[item.entity];
        if (byEntity && byEntity[item.action]) {
            return byEntity[item.action];
        }
        var action = ACTIONS[item.action] || ACTIONS.update;
        var label  = item.entity === 'exercise' ? 'Exercice' : 'Humeur';
        return label + ' ' + action.label;
    }

    function buildCard(item) {
        var action = ACTIONS[item.action] || { icon: '&#8226;' };

        var card = document.createElement('article');
        card.className = 'notif-toast notif-' + (item.action || 'update');
        card.setAttribute('data-notif-id', String(item.id));

        var icon = document.createElement('span');
        icon.className = 'notif-toast-icon';
        icon.setAttribute('aria-hidden', 'true');
        icon.innerHTML = action.icon;

        var body = document.createElement('div');
        body.className = 'notif-toast-body';

        var title = document.createElement('h2');
        title.className = 'notif-toast-title';
        title.textContent = buildTitle(item);

        var message = document.createElement('p');
        message.className = 'notif-toast-message';
        message.textContent = item.message || '';
        message.title = item.message || '';

        var time = document.createElement('span');
        time.className = 'notif-toast-time';
        time.textContent = item.time_ago || 'à l\'instant';

        body.appendChild(title);
        body.appendChild(message);
        body.appendChild(time);

        var close = document.createElement('button');
        close.type = 'button';
        close.className = 'notif-toast-close';
        close.setAttribute('aria-label', 'Fermer la notification');
        close.innerHTML = '&times;';
        close.addEventListener('click', function () { dismiss(card); });

        var progress = document.createElement('span');
        progress.className = 'notif-toast-progress';
        progress.setAttribute('aria-hidden', 'true');
        progress.style.animationDuration = LIFE_MS + 'ms';

        card.appendChild(icon);
        card.appendChild(body);
        card.appendChild(close);
        card.appendChild(progress);

        return card;
    }

    function show(item) {
        if (seenIds[item.id]) { return; }
        seenIds[item.id] = true;

        var card = buildCard(item);
        root.insertBefore(card, root.firstChild);

        var cards = root.querySelectorAll('.notif-toast');
        for (var i = MAX_VISIBLE; i < cards.length; i++) {
            root.removeChild(cards[i]);
        }

        armAutoDismiss(card);
    }

    function markRead() {
        if (!cfg.csrf) { return; }
        fetch(cfg.readEndpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                'Accept': 'application/json'
            },
            body: 'csrf_token=' + encodeURIComponent(cfg.csrf)
        }).catch(function () {});
    }

    function load() {
        if (document.hidden) { return; }

        fetch(cfg.endpoint, {
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { 'Accept': 'application/json' }
        }).then(function (response) {
            if (!response.ok) { throw new Error('http'); }
            return response.json();
        }).then(function (data) {
            var items = data.items || [];
            if (!items.length) {
                if (firstRun) { storeLastSeen(0); firstRun = false; }
                return;
            }

            var maxId = lastSeen || 0;
            items.forEach(function (item) {
                if (item.id > maxId) { maxId = item.id; }
            });

            var candidates = items.filter(function (item) {
                if (firstRun) { return !item.is_read; }
                return item.id > (lastSeen || 0);
            });

            // Du plus ancien au plus récent : le plus récent termine en haut.
            candidates.sort(function (a, b) { return a.id - b.id; });
            if (candidates.length > 3) { candidates = candidates.slice(-3); }
            candidates.forEach(show);

            lastSeen = maxId;
            firstRun = false;
            storeLastSeen(maxId);

            if (candidates.length && data.unread > 0) { markRead(); }
        }).catch(function () {
            /* Silencieux : nouvel essai au prochain cycle. */
        });
    }

    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) { load(); }
    });

    load();
    window.setInterval(load, cfg.pollMs || 20000);
})();
</script>
