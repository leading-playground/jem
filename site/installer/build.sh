#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT
export TZ=UTC
install -m 0644 files_giglab.xml script.php user.css "$work/"
touch -t 202601010000 "$work/"*
package=giglab-1.1.0.zip
(cd "$work" && zip -q -0 -X "$package" files_giglab.xml script.php user.css)
mv "$work/$package" .
sha256sum "$package"
