#!/usr/bin/env bash
# Test de bout en bout (HTTP réel) : parcours visiteur, utilisateur et administrateur.
# Prérequis : application lancée (php -S 127.0.0.1:4000 -t public) sur une base alimentée par database/seed.sql.
# Usage : tests/smoke.sh [URL_DE_BASE]
BASE="${1:-http://127.0.0.1:4000}"
JAR="$(mktemp)"; PASS=0; FAIL=0
check() { # check "libellé" "motif attendu" "contenu"
  # Les apostrophes sont échappées en &#039; par View::e() : on les décode avant comparaison
  if grep -q -- "$2" <<<"${3//&#039;/\'}"; then PASS=$((PASS+1)); echo "  ok   $1"; else FAIL=$((FAIL+1)); echo "  FAIL $1 (attendu : $2)"; fi
}
token() { curl -s -b "$JAR" -c "$JAR" "$BASE$1" | grep -o 'name="_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'; }
get()  { curl -s -b "$JAR" -c "$JAR" -L "$BASE$1"; }
code() { curl -s -o /dev/null -w "%{http_code}" -b "$JAR" -c "$JAR" "$@"; }
post() { # post chemin données... -> suit la redirection, affiche le HTML final
  local path="$1"; shift; curl -s -b "$JAR" -c "$JAR" -L "$BASE$path" "$@"; }
FUTUR1=$(date -d '+10 days 08:00' '+%Y-%m-%dT%H:%M'); FUTUR2=$(date -d '+10 days 10:00' '+%Y-%m-%dT%H:%M')

echo "== Visiteur"
H=$(get /)
check "accueil accessible" "Touche pas au klaxon" "$H"
check "message de connexion" "veuillez vous connecter" "$H"
check "bouton Connexion" ">Connexion<" "$H"
! grep -q "Créer un trajet" <<<"$H" && { PASS=$((PASS+1)); echo "  ok   pas de bouton Créer un trajet"; } || { FAIL=$((FAIL+1)); echo "  FAIL bouton Créer visible"; }
absent() { if grep -q -- "$2" <<<"$3"; then FAIL=$((FAIL+1)); echo "  FAIL $1"; else PASS=$((PASS+1)); echo "  ok   $1"; fi; }
absent "trajet complet (0 place) masqué" "$(date -d '+9 days' '+%d/%m/%y')" "$H"
absent "trajet passé masqué" "$(date -d '-3 days' '+%d/%m/%y')" "$H"
check "accès /trajets/creer redirige vers connexion" "302" "$(code "$BASE/trajets/creer")"
check "accès /admin redirige" "302" "$(code "$BASE/admin")"

echo "== Connexion utilisateur"
T=$(token /connexion)
H=$(post /connexion --data-urlencode "_token=$T" --data-urlencode "email=alexandre.martin@email.fr" --data-urlencode "password=mauvais")
check "mauvais mot de passe refusé" "Identifiant ou mot de passe incorrect" "$H"
T=$(token /connexion)
H=$(post /connexion --data-urlencode "_token=$T" --data-urlencode "email=alexandre.martin@email.fr" --data-urlencode "password=Klaxon2024!")
check "connexion OK + flash" "Connexion réussie" "$H"
check "Bonjour prénom nom" "Bonjour Alexandre Martin" "$H"
check "bouton Créer un trajet" "Créer un trajet" "$H"
check "icône modifier sur ses trajets" "/trajets/1/modifier" "$H"
! grep -q "/trajets/2/modifier" <<<"$H" && { PASS=$((PASS+1)); echo "  ok   pas d'icône modifier sur le trajet d'un autre"; } || { FAIL=$((FAIL+1)); echo "  FAIL modifier visible sur trajet d'autrui"; }
check "modale détails (téléphone auteur)" 'data-telephone="0698765432"' "$H"
check "403 logique : /admin refusé à un utilisateur" "Accès réservé aux administrateurs" "$(get /admin)"

echo "== Création de trajet"
T=$(token /trajets/creer)
H=$(post /trajets --data-urlencode "_token=$T" -d agence_depart_id=1 -d agence_arrivee_id=1 --data-urlencode "date_depart=$FUTUR1" --data-urlencode "date_arrivee=$FUTUR2" -d places_total=3 -d places_dispo=3)
check "départ = arrivée refusé" "doit être différente" "$H"
H=$(post /trajets --data-urlencode "_token=$T" -d agence_depart_id=1 -d agence_arrivee_id=2 --data-urlencode "date_depart=$FUTUR2" --data-urlencode "date_arrivee=$FUTUR1" -d places_total=3 -d places_dispo=3)
check "arrivée avant départ refusée" "après le départ" "$H"
H=$(post /trajets --data-urlencode "_token=$T" -d agence_depart_id=1 -d agence_arrivee_id=2 --data-urlencode "date_depart=2020-01-01T08:00" --data-urlencode "date_arrivee=2020-01-01T10:00" -d places_total=3 -d places_dispo=3)
check "départ passé refusé" "dans le futur" "$H"
H=$(post /trajets --data-urlencode "_token=$T" -d agence_depart_id=1 -d agence_arrivee_id=2 --data-urlencode "date_depart=$FUTUR1" --data-urlencode "date_arrivee=$FUTUR2" -d places_total=3 -d places_dispo=5)
check "places dispo > total refusé" "ne peuvent pas dépasser" "$H"
H=$(post /trajets -d "_token=mauvais" -d agence_depart_id=1 -d agence_arrivee_id=2 --data-urlencode "date_depart=$FUTUR1" --data-urlencode "date_arrivee=$FUTUR2" -d places_total=3 -d places_dispo=3)
check "CSRF invalide refusé" "Session expirée" "$H"
H=$(post /trajets --data-urlencode "_token=$T" -d agence_depart_id=1 -d agence_arrivee_id=2 --data-urlencode "date_depart=$FUTUR1" --data-urlencode "date_arrivee=$FUTUR2" -d places_total=3 -d places_dispo=3)
check "création OK + flash" "Le trajet a été créé" "$H"
check "redirigé vers la liste" "Trajets proposés" "$H"

echo "== Modification / suppression"
H=$(get /trajets/2/modifier)
check "modifier le trajet d'autrui refusé" "propres trajets" "$H"
H=$(get /trajets/1/modifier)
check "formulaire de modification prérempli" 'name="places_total"' "$H"
T=$(token /trajets/1/modifier)
H=$(post /trajets/1/modifier --data-urlencode "_token=$T" -d agence_depart_id=1 -d agence_arrivee_id=3 --data-urlencode "date_depart=$FUTUR1" --data-urlencode "date_arrivee=$FUTUR2" -d places_total=4 -d places_dispo=2)
check "modification OK + flash" "Le trajet a été modifié" "$H"
H=$(post /trajets/2/supprimer --data-urlencode "_token=$T")
check "supprimer le trajet d'autrui refusé" "propres trajets" "$H"
H=$(post /trajets/8/supprimer --data-urlencode "_token=$T")
check "suppression OK + flash" "Le trajet a été supprimé" "$H"
H=$(post /deconnexion --data-urlencode "_token=$T")
check "déconnexion" "Vous avez été déconnecté" "$H"
check "retour visiteur" ">Connexion<" "$H"

echo "== Administrateur"
T=$(token /connexion)
H=$(post /connexion --data-urlencode "_token=$T" --data-urlencode "email=admin@email.fr" --data-urlencode "password=Admin2024!")
check "connexion admin -> tableau de bord" "Tableau de bord" "$H"
check "menu Utilisateurs/Agences/Trajets" ">Utilisateurs<" "$H"
check "lien du logo vers le tableau de bord" 'navbar-brand" href="/admin"' "$H"
check "liste des utilisateurs" "dupuis" "$(get /admin/utilisateurs | tr 'A-Z' 'a-z')"
check "liste des agences" "Montpellier" "$(get /admin/agences)"
T=$(token /admin/agences/creer)
H=$(post /admin/agences --data-urlencode "_token=$T" --data-urlencode "nom=Dijon")
check "création agence + flash" "L'agence a été créée" "$H"
H=$(post /admin/agences --data-urlencode "_token=$T" --data-urlencode "nom=dijon")
check "doublon d'agence refusé" "existe déjà" "$H"
H=$(post /admin/agences --data-urlencode "_token=$T" --data-urlencode "nom=")
check "nom vide refusé" "obligatoire" "$H"
ID=$(get /admin/agences | grep -A8 "<td>Dijon</td>" | grep -o '/admin/agences/[0-9]*/modifier' | head -1 | grep -o '[0-9]*')
H=$(post /admin/agences/$ID/modifier --data-urlencode "_token=$T" --data-urlencode "nom=Dijon Nord")
check "modification agence + flash" "L'agence a été modifiée" "$H"
H=$(post /admin/agences/1/supprimer --data-urlencode "_token=$T")
check "suppression d'une agence utilisée refusée" "des trajets l'utilisent" "$H"
H=$(post /admin/agences/$ID/supprimer --data-urlencode "_token=$T")
check "suppression agence + flash" "L'agence a été supprimée" "$H"
check "liste des trajets (admin)" "Places total" "$(get /admin/trajets)"
H=$(post /admin/trajets/13/supprimer --data-urlencode "_token=$T")
check "suppression trajet par l'admin + flash" "Le trajet a été supprimé" "$H"
echo; echo "Résultat : $PASS réussis, $FAIL échecs"; rm -f "$JAR"; [ "$FAIL" -eq 0 ]
