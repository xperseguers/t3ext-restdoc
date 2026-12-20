#!/bin/sh
# Checks the acceptance URLs of the demo site (see AI.md §6). Usage: acceptance.sh [base-url]
BASE=${1:-https://lionsbase.ddev.site}
fail=0
check() {
    code=$(curl -sk -o /tmp/restdoc-acceptance.html -w '%{http_code}' "$BASE$2")
    if [ "$code" = "$1" ] && { [ -z "$3" ] || grep -q "$3" /tmp/restdoc-acceptance.html; }; then
        echo "ok   $code $2"
    else
        echo "FAIL $code (expected $1 $3) $2"; fail=1
    fi
}
D=/resources/documentation
check 200 $D/english.html '<title>'
check 200 $D/english/General/Index.html '<title>General'
check 200 $D/english/General/Introduction/Architecture.html 'Architecture of LionsBase'
check 404 $D/english/Nope/Missing.html
check 200 $D/francais.html 'Documentation LionsBase'
check 200 $D/francais/General/Index.html '<title>Général'
check 200 $D/francais/General/Introduction/Architecture.html 'english/General/Introduction/Architecture.html">English'
check 200 $D/english/General/Introduction/Architecture.html 'rel="next"'
check 200 $D/english/General/Introduction/Architecture.html 'class="current"'
check 200 $D/english/search.html 'data-restdoc-index="/fileadmin/_rest/lionsbase/en/searchindex.json"'
check 200 $D/francais/recherche.html 'data-restdoc-url="/resources/documentation/francais/RESTDOCCHAPTER.html"'
check 200 $D/english/_sources/General/Introduction/Architecture.rst.txt.html 'Architecture'
check 404 $D/english/_sources/Nope.rst.txt.html
exit $fail
