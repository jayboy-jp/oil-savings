#!/usr/bin/env bash
# End-to-end checks against the running app: docker compose up -d && tests/smoke.sh
set -u

cd "$(dirname "$0")/.." || exit 1
# Uses whatever port the web container is published on, unless BASE_URL is set.
BASE="${BASE_URL:-http://localhost:$(docker compose port web 80 | sed 's/.*://')}"
TMP="$(mktemp -d)"
EMAIL="smoke-$$-$RANDOM@example.com"
TAG="smoke-$$-$RANDOM"
PASS=0
FAIL=0

cleanup() {
    # Deleting the test user also removes its calculations (ON DELETE CASCADE).
    docker compose exec -T db sh -c 'exec mysql -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' >/dev/null 2>&1 <<SQL
DELETE FROM users WHERE email = '$EMAIL';
DELETE FROM calculations WHERE label LIKE '%$TAG%';
SQL
    rm -rf "$TMP"
}
trap cleanup EXIT

# Right after "docker compose up" the web server may still be starting.
for _ in $(seq 30); do
    curl -s -o /dev/null "$BASE/login.php" && break
    sleep 1
done
curl -s -o /dev/null "$BASE/login.php" || { echo "The app is not answering at $BASE. Is it running?" >&2; exit 1; }

ok()   { PASS=$((PASS + 1)); printf '  ok    %s\n' "$1"; }
bad()  { FAIL=$((FAIL + 1)); printf '  FAIL  %s\n' "$1"; }
has()  { if grep -qF -- "$2" <<<"$3"; then ok "$1"; else bad "$1 (missing: $2)"; fi; }
hasnt(){ if grep -qF -- "$2" <<<"$3"; then bad "$1 (found: $2)"; else ok "$1"; fi; }
is()   { if [ "$2" = "$3" ]; then ok "$1"; else bad "$1 (expected $2, got $3)"; fi; }

# get JAR PATH            -> page body
get()  { curl -s -b "$TMP/$1" -c "$TMP/$1" "$BASE$2"; }
# code JAR PATH [args...] -> HTTP status only
code() { local jar=$1 path=$2; shift 2; curl -s -o /dev/null -w '%{http_code}' -b "$TMP/$jar" -c "$TMP/$jar" "$@" "$BASE$path"; }
# post JAR PATH [field=value...] -> "status redirect", body left in $TMP/body
post() {
    local jar=$1 path=$2; shift 2
    local args=()
    for field in "$@"; do args+=(--data-urlencode "$field"); done
    curl -s -o "$TMP/body" -w '%{http_code} %{redirect_url}' -b "$TMP/$jar" -c "$TMP/$jar" "${args[@]}" "$BASE$path"
}
token() { get "$1" "$2" | grep -o 'name="csrf" value="[^"]*"' | head -1 | sed 's/.*value="//; s/"$//'; }

echo "Access control and headers"
is  "dashboard needs login"        302 "$(code anon /dashboard.php)"
is  "calculator needs login"       302 "$(code anon /calculator.php)"
is  "products needs login"         302 "$(code anon /products.php)"
is  "PHP source is not served"     404 "$(code anon /src/db.php)"
is  "no directory listing"         403 "$(code anon /assets/)"
HEADERS="$(curl -sI "$BASE/login.php")"
has "sends a Content-Security-Policy" "Content-Security-Policy: default-src 'self'" "$HEADERS"
has "session cookie is HttpOnly"      "HttpOnly" "$HEADERS"
hasnt "hides the PHP version"         "X-Powered-By" "$HEADERS"

echo "Login"
T="$(token demo /login.php)"
is  "login without CSRF token is blocked" "403 " "$(post demo /login.php email=demo@example.com password=demo1234)"
post demo /login.php "csrf=$T" email=demo@example.com password=wrong-password >/dev/null
has "wrong password is refused" "Email or password is incorrect." "$(cat "$TMP/body")"
post demo /login.php "csrf=$T" "email=' OR '1'='1" "password=' OR '1'='1" >/dev/null
has "SQL injection attempt is refused" "Email or password is incorrect." "$(cat "$TMP/body")"
is  "array input does not crash" 200 "$(code demo /login.php --data "csrf=$T&email[]=a&password[]=b")"
BEFORE="$(awk '$6 == "oil_session" {print $7}' "$TMP/demo")"
is  "demo login succeeds" "302 $BASE/dashboard.php" "$(post demo /login.php "csrf=$T" email=demo@example.com password=demo1234)"
AFTER="$(awk '$6 == "oil_session" {print $7}' "$TMP/demo")"
if [ -n "$AFTER" ] && [ "$BEFORE" != "$AFTER" ]; then ok "session id changes at login"; else bad "session id changes at login"; fi

echo "Seeded figures"
PAGE="$(get demo /dashboard.php)"
has "shows demo calculation"     "Main kitchen fryers" "$PAGE"
has "shows brochure saving"      "€4,160.00" "$PAGE"
has "shows second saving"        "€1,372.80" "$PAGE"

echo "Create, edit, delete"
T="$(token demo /calculator.php)"
is  "saves a calculation" "302 $BASE/dashboard.php" "$(post demo /calculator.php "csrf=$T" "label=$TAG <b>x</b>" weekly_litres=100 price_per_litre=2 product_type_id=1 device_price=1500 yearly_filter_cost=200)"
PAGE="$(get demo /dashboard.php)"
has "lists it, with the name escaped" "$TAG &lt;b&gt;x&lt;/b&gt;" "$PAGE"
hasnt "never emits the raw markup"    "$TAG <b>x</b>" "$PAGE"
has "computes money saved on server"  "€5,200.00" "$PAGE"
has "computes payback"                "3.6 months" "$PAGE"
ID="$(grep -A40 -F "$TAG" <<<"$PAGE" | grep -o 'calculator.php?id=[0-9]*' | head -1 | cut -d= -f2)"
has "edit form is prefilled" 'value="100.00"' "$(get demo "/calculator.php?id=$ID")"
is  "updates it" "302 $BASE/dashboard.php" "$(post demo "/calculator.php?id=$ID" "csrf=$T" "label=$TAG edited" weekly_litres=100 "price_per_litre=2,50" product_type_id=2)"
PAGE="$(get demo /dashboard.php)"
has "shows the new figure (30% at 2.50)" "€3,900.00" "$PAGE"
post demo /calculator.php "csrf=$T" label= weekly_litres=-1 price_per_litre=abc product_type_id=99 >/dev/null
has "rejects invalid input"  "Choose what you mostly fry." "$(cat "$TMP/body")"
has "keeps what was typed"   'value="abc"' "$(cat "$TMP/body")"

echo "Another user cannot reach it"
T2="$(token other /register.php)"
is  "registers a second user" "302 $BASE/calculator.php" "$(post other /register.php "csrf=$T2" name=Other "email=$EMAIL" company= password=long-enough-1 password_confirmation=long-enough-1)"
T2="$(token other /calculator.php)"
PAGE="$(get other /dashboard.php)"
has "starts with an empty list" "You have no calculations yet." "$PAGE"
is  "cannot open it"   404 "$(code other "/calculator.php?id=$ID")"
is  "cannot change it" "404 " "$(post other "/calculator.php?id=$ID" "csrf=$T2" label=stolen weekly_litres=1 price_per_litre=1 product_type_id=1)"
is  "cannot delete it" "404 " "$(post other /calculation-delete.php "csrf=$T2" "id=$ID")"
has "owner still has it" "$TAG edited" "$(get demo /dashboard.php)"
T3="$(token again /register.php)"
post again /register.php "csrf=$T3" name=Other "email=$EMAIL" company= password=long-enough-1 password_confirmation=long-enough-1 >/dev/null
has "refuses a duplicate email" "An account with that email already exists." "$(cat "$TMP/body")"

echo "Delete and log out"
is  "delete needs the CSRF token" "403 " "$(post demo /calculation-delete.php "id=$ID")"
is  "owner deletes it" "302 $BASE/dashboard.php" "$(post demo /calculation-delete.php "csrf=$T" "id=$ID")"
hasnt "it is gone" "$TAG edited" "$(get demo /dashboard.php)"
is  "products page loads" 200 "$(code demo /products.php)"
is  "logout" "302 $BASE/login.php" "$(post demo /logout.php "csrf=$T")"
is  "session is over" 302 "$(code demo /dashboard.php)"

printf '\n%d passed, %d failed\n' "$PASS" "$FAIL"
[ "$FAIL" -eq 0 ]
