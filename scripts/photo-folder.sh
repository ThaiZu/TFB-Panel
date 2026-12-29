#!/usr/bin/env bash
# Run on the server by the deployments: bash -s -- <panel folder>
# Makes storage/competitor-photos (services/ShopDashboard/competition_photos.php), private, where the web server may write.
# The photos already there are never touched. A folder that cannot be opened to it is a warning: the page then shows no « + ».
set -euo pipefail
folder=$1/storage/competitor-photos
if ! mkdir -p "$folder"; then echo "::warning::The folder of the competitors' photos cannot be made"; exit 0; fi
# The user of the PHP workers, also seen from the host when PHP runs in a container.
web=${PANEL_WEB_UID:-$(ps -eo uid=,comm= | awk '$1 != 0 && $2 ~ /^(php-fpm|apache2|httpd|frankenphp)/ && !seen++ { print $1 }')}
if [ -z "$web" ]; then echo "::warning::The user of the web server is not found: the photos of the competitors may not be kept"; exit 0; fi
if [ "$(stat -c %u "$folder")" = "$web" ]; then chmod 700 "$folder" 2>/dev/null || true
elif chown "$web" "$folder" 2>/dev/null; then chmod 700 "$folder"
elif command -v setfacl >/dev/null && setfacl -m "u:$web:rwx" "$folder" 2>/dev/null; then :
elif [ "$(stat -c %g "$folder")" = "$web" ] && chmod 770 "$folder" 2>/dev/null; then :
elif chgrp "$web" "$folder" 2>/dev/null && chmod 770 "$folder"; then :
# Neither root nor ACLs here: like /tmp, anyone may add, nobody may list, nor touch what is another's. Each shop's own folder is made by PHP, for itself only (0700).
elif chmod 1733 "$folder" 2>/dev/null; then :
else echo "::warning::The web server cannot write in the folder of the competitors' photos"; exit 0; fi
echo "The folder of the competitors' photos is ready"
