# Pinned toolchain for building reproducible release tarballs.
# Used by `make release-container` locally and in GitHub Actions, so that
# maintainers can rebuild a release bit-for-bit before signing it.
# Base images are pinned by multi-arch manifest digest. The output is
# architecture independent (amd64 and arm64 builds are bit-identical).

FROM docker.io/library/composer:2.11@sha256:e9b7acaf51666397cca0df2e570b7e1bf01a3bb8154737244025b6e215baaa0e AS composer

FROM docker.io/library/node:26-trixie-slim@sha256:a74d637856659a6f5bb7e8e815a0c9c0be1901711ae0d0279c1e8a53e8d0c27e AS node

FROM docker.io/library/php:8.4-cli-trixie@sha256:d651ca5519da2540f5c7c90488f6e6296a8a768abe6d379a6f53b73d5c413b89

RUN apt-get update && \
    apt-get install -y --no-install-recommends gzip make perl tar unzip && \
    rm -rf /var/lib/apt/lists/*

COPY --from=composer /usr/bin/composer /usr/local/bin/composer
COPY --from=node /usr/local/bin/node /usr/local/bin/node
COPY --from=node /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm && \
    ln -s ../lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

ENV COMPOSER_HOME=/tmp/composer \
    npm_config_cache=/tmp/npm-cache \
    TZ=UTC \
    LC_ALL=C.UTF-8

WORKDIR /src
