#!/bin/sh
# Installs the demo site (page tree, content elements, templates, site configuration) in the DDEV project hosting
# the extension (vendor/causal/restdoc). Run from anywhere:
#
#   vendor/causal/restdoc/Build/dev-site/install.sh
#
# Requires: the extension installed and set up (ddev typo3 extension:setup), and the Sphinx JSON documentation
# in public/fileadmin/_rest/lionsbase/{en,fr}/ and the DDEV hostname "lionsbase" (ddev config --additional-hostnames=lionsbase).
set -e
cd "$(dirname "$0")/../../../../.."   # project root (vendor/causal/restdoc/Build/dev-site -> ../../../../..)
SRC=vendor/causal/restdoc/Build/dev-site

ddev mysql < "$SRC/seed.sql"
mkdir -p config/sites/lionsbase
cp "$SRC/site-config.yaml" config/sites/lionsbase/config.yaml
ddev typo3 cache:flush
echo "Demo site ready: https://lionsbase.ddev.site/resources/documentation/english.html"
