#!/usr/bin/env bash
# Run on the server by the deployments: bash -s -- <panel folder> [mail server] [ports…]
# Makes config/mailbox-key.php (core/MailboxCookie.php), once, when the mail server answers on every port with a valid certificate.
# The key never leaves the server and is never printed. To turn the mailbox off, set PANEL_MAILBOX_KEY to anything that is not a key.
set -euo pipefail
panel=$1 host=${2:-ssl0.ovh.net}
if [ $# -gt 2 ]; then ports=("${@:3}"); else ports=(993 465); fi
file=$panel/config/mailbox-key.php

closed=()
for port in "${ports[@]}"; do
  if timeout 10 openssl s_client -connect "$host:$port" -servername "$host" -verify_hostname "$host" -verify_return_error </dev/null >/dev/null 2>&1; then
    echo "$host:$port answers"
  else
    closed+=("$host:$port")
  fi
done
if [ ${#closed[@]} -gt 0 ]; then echo "::warning::The shop mailbox cannot reach ${closed[*]} from this server"; fi

if [ -e "$file" ]; then echo "The key of the mailbox is already there"; exit 0; fi
if [ ${#closed[@]} -gt 0 ]; then echo "No key is made: the mailbox stays closed"; exit 0; fi

umask 077
new=$(mktemp "$panel/config/.mailbox-key.XXXXXX")
trap 'rm -f "$new"' EXIT
key=$(openssl rand -base64 32)
printf "<?php\nreturn '%s';\n" "$key" > "$new"
# The web server reads it like the other files of this folder.
like=$panel/config/assistant_knowledge.json
chgrp --reference="$like" "$new" 2>/dev/null || true
chmod --reference="$like" "$new"
mv -n "$new" "$file"
echo "The key of the mailbox is made"
