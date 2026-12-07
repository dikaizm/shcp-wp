#!/bin/sh
# Run on stelar-server-02: pull the latest theme/config into the second preview.
set -e
cd /opt/shcp-staging-2
git -C repo pull --ff-only
cp repo/deploy/staging-2/compose.yml repo/deploy/staging/php.ini repo/deploy/staging/fpm.conf .
mkdir -p html/wp-content/mu-plugins
ln -sfn /opt/shcp-staging-2/repo/shcp-child html/wp-content/themes/shcp-child
ln -sfn /opt/shcp-staging-2/repo/deploy/staging/shcp-staging-mail.php html/wp-content/mu-plugins/shcp-staging-mail.php
docker compose up -d
docker compose --profile tools run --rm -T cli wp elementor flush-css 2>/dev/null || true
echo "staging-2 updated: $(git -C repo log -1 --format='%h %s')"
