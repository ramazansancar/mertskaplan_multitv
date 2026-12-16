ARG ALPINE_IMAGE=public.ecr.aws/docker/library/alpine:3.25
FROM ${ALPINE_IMAGE}

RUN apk add --no-cache lighttpd php84-cgi php84-curl php84-opcache php84-openssl php84-pecl-redis \
    && test -s /etc/ssl/certs/ca-certificates.crt \
    && mkdir -p /var/www/multitv/cache \
    && chown lighttpd:lighttpd /var/www/multitv/cache

COPY docker/lighttpd.conf /etc/lighttpd/lighttpd.conf
COPY docker/php.ini /etc/php84/conf.d/99-multitv.ini
COPY LICENSE /usr/share/licenses/multitv/LICENSE

WORKDIR /var/www/multitv
COPY assets/ assets/
COPY app/ app/
COPY i18n/ i18n/
COPY index.php detail.php embed.php get.php m3u8.php no-connection.php favicon.ico manifest.webmanifest ./

USER lighttpd
RUN lighttpd -tt -f /etc/lighttpd/lighttpd.conf
EXPOSE 8080
HEALTHCHECK --interval=30s --timeout=5s --start-period=5s --retries=3 \
    CMD wget -q -T 3 -O - 'http://127.0.0.1:8080/?channelSize=1' | grep -q 'id="channel-data"'
CMD ["lighttpd", "-D", "-f", "/etc/lighttpd/lighttpd.conf"]
