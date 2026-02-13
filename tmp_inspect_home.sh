#!/bin/sh
set -e
COOKIE=/tmp/inspect_cookie.txt
rm -f "$COOKIE"

curl -s -c "$COOKIE" "http://localhost/index.php?action=Login&module=Users" >/tmp/inspect_login.html
curl -s -c "$COOKIE" -b "$COOKIE" \
  -d "module=Users&action=Authenticate&return_module=Users&return_action=Login&user_name=admin&username_password=admin" \
  "http://localhost/index.php" >/dev/null
curl -s -c "$COOKIE" -b "$COOKIE" "http://localhost/index.php?module=Home&action=index" >/tmp/inspect_home.html

echo "=== HEADER MARKUP (menu/nav hints) ==="
grep -nE "moduleList|desktop-toolbar|navbar|sidebar|quickcreatetop|grouptab|toolbar|actionMenuSidebar|p_header" /tmp/inspect_home.html | head -n 120 || true
echo
echo "=== TOP OF HOME HTML ==="
sed -n '1,320p' /tmp/inspect_home.html
echo
echo "=== CSS SELECTOR PRESENCE ==="
curl -s -b "$COOKIE" "http://localhost/cache/themes/suite8/css/Dawn/style.css" >/tmp/inspect_style.css
for pat in ".desktop-toolbar" ".navbar" ".moduleList" ".quickcreatetop" ".actionMenuSidebar" ".p_header" ".topnav" ".tabmenu"; do
  if grep -q "$pat" /tmp/inspect_style.css; then
    echo "FOUND $pat"
  else
    echo "MISSING $pat"
  fi
done

