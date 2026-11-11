#!/bin/sh
# Renders the database seed dump with the SMF version from .env.
#
# The MariaDB image imports every *.sql found in /docker-entrypoint-initdb.d
# only while the data volume is created, and does it as the unprivileged mysql
# user. The dump is therefore rendered during the image build, so dump.sql never
# has to be edited by hand when the SMF version changes.
set -eu

template=${1:-./dump.sql}
target=${2:-/docker-entrypoint-initdb.d/dump.sql}

: "${SMF_VERSION:?SMF_VERSION is required to render the database dump}"

if [ ! -f "$template" ]; then
	printf 'Dump template %s not found.\n' "$template" >&2
	exit 1
fi

sed -E \
	-e 's/(window\.smfVersion = \\"SMF )[0-9][0-9.]*/\1'"$SMF_VERSION"'/' \
	-e 's/(\\"version\\":\\"SMF )[0-9][0-9.]*/\1'"$SMF_VERSION"'/' \
	-e "s/('smfVersion',[[:space:]]*')[0-9][0-9.]*/\1$SMF_VERSION/" \
	"$template" > "$target"

printf 'Database dump rendered for SMF %s.\n' "$SMF_VERSION"
