FROM mariadb:12

ARG SMF_VERSION

COPY dockerfiles/dump.sql /tmp/smf-dump.sql
COPY dockerfiles/mariadb/render-smf-dump.sh /usr/local/bin/render-smf-dump.sh

RUN set -eux; \
    sh /usr/local/bin/render-smf-dump.sh /tmp/smf-dump.sql /docker-entrypoint-initdb.d/dump.sql; \
    rm /tmp/smf-dump.sql
