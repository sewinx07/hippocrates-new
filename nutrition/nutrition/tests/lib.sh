#!/usr/bin/env bash
# tests/lib.sh - petites fonctions curl pour tester l'application (cookies + jeton CSRF).
# Usage :  source tests/lib.sh ; BASE=http://127.0.0.1:8206/index.php
#          J=$(mktemp) ; login $J admin 'Hippocrates2026!'
#          page $J "nutrition"              # GET  -> corps HTML
#          code $J "nutrition"              # GET  -> code HTTP
#          post $J "nutrition.water" "delta=1"   # POST avec jeton CSRF automatique -> code HTTP + Location
BASE=${BASE:-http://127.0.0.1:8206/index.php}

csrf() { # $1 = jar ; jeton présent dans le formulaire de déconnexion (connecté) ou de connexion (anonyme)
    local t
    t=$(curl -s -L -b "$1" -c "$1" "$BASE?action=home" | grep -o 'name="csrf_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//')
    [ -z "$t" ] && t=$(curl -s -b "$1" -c "$1" "$BASE?action=login" | grep -o 'name="csrf_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//')
    echo "$t"
}
page() { curl -s -b "$1" -c "$1" "$BASE?action=$2"; }
code() { curl -s -o /dev/null -w "%{http_code}" -b "$1" -c "$1" "$BASE?action=$2"; }
post() { # $1 jar, $2 action, $3 données urlencodées (sans csrf_token)
    local t; t=$(csrf "$1")
    curl -s -o /dev/null -w "%{http_code} %{redirect_url}\n" -b "$1" -c "$1" -X POST --data "csrf_token=$t&$3" "$BASE?action=$2"
}
postbody() { local t; t=$(csrf "$1"); curl -s -b "$1" -c "$1" -X POST --data "csrf_token=$t&$3" "$BASE?action=$2"; }
login() { # $1 jar, $2 email, $3 mot de passe
    local t; t=$(curl -s -b "$1" -c "$1" "$BASE?action=login" | grep -o 'name="csrf_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//')
    curl -s -o /dev/null -w "%{http_code} %{redirect_url}\n" -b "$1" -c "$1" -X POST \
        --data-urlencode "csrf_token=$t" --data-urlencode "login=$2" --data-urlencode "password=$3" "$BASE?action=login"
}
