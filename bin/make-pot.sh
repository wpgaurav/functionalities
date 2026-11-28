#!/usr/bin/env bash
#
# Single source of truth for regenerating languages/functionalities.pot.
#
#   bin/make-pot.sh           rewrite the committed template
#   bin/make-pot.sh --check   regenerate to a temp file and diff (used by CI)
#
# CI runs the exact same command a developer does, so the freshness check can
# never fail on a flag or header that only one side passes.

set -euo pipefail

cd "$(dirname "$0")/.."

TARGET="languages/functionalities.pot"
HEADERS='{"Report-Msgid-Bugs-To":"https://github.com/wpgaurav/functionalities/issues"}'
EXCLUDE="tests,src,node_modules,vendor,build,assets/vendor,bin"

# The built WordPress 7 admin bundle is over a megabyte, and wp-cli parses it
# with a full JavaScript parser to find i18n calls. PHP's default 128M limit is
# not enough for that, so wp-cli runs under a raised limit here. A phar has no
# shell wrapper to read WP_CLI_PHP_ARGS, hence the explicit php invocation.
PHP_BIN="${PHP_BIN:-php}"
MEMORY_LIMIT="${MAKE_POT_MEMORY_LIMIT:-512M}"

if [ -n "${WP_CLI:-}" ]; then
	WP="$WP_CLI"
elif command -v wp >/dev/null 2>&1; then
	WP_PATH="$(command -v wp)"
	if head -c 32 "$WP_PATH" | grep -q 'php'; then
		WP="$PHP_BIN -d memory_limit=$MEMORY_LIMIT $WP_PATH"
	else
		# A shell-wrapped install passes the limit through to its own PHP call.
		export WP_CLI_PHP_ARGS="-d memory_limit=$MEMORY_LIMIT"
		WP="wp"
	fi
else
	PHAR="${TMPDIR:-/tmp}/wp-cli.phar"
	[ -f "$PHAR" ] || curl -sSL -o "$PHAR" \
		https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar
	WP="$PHP_BIN -d memory_limit=$MEMORY_LIMIT $PHAR"
fi

generate() {
	# shellcheck disable=SC2086
	$WP i18n make-pot . "$1" \
		--slug=functionalities \
		--domain=functionalities \
		--headers="$HEADERS" \
		--exclude="$EXCLUDE" >/dev/null
}

if [ "${1:-}" = "--check" ]; then
	EXPECTED="$(mktemp)"
	trap 'rm -f "$EXPECTED"' EXIT
	generate "$EXPECTED"
	if diff <(grep -v 'POT-Creation-Date' "$TARGET") \
	        <(grep -v 'POT-Creation-Date' "$EXPECTED"); then
		echo "$TARGET is current."
	else
		echo "::error::$TARGET is stale. Run bin/make-pot.sh and commit the result."
		exit 1
	fi
else
	generate "$TARGET"
	echo "Wrote $TARGET"
fi
