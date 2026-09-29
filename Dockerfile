FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libsqlite3-dev \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install pdo pdo_sqlite \
    && docker-php-ext-enable opcache

COPY docker/000-default.conf /etc/apache2/sites-available/000-default.conf
COPY docker/security.ini /usr/local/etc/php/conf.d/security.ini
RUN a2enmod rewrite headers

# The application lives in /srv/dpsnet; only public_html is ever served.
WORKDIR /srv/dpsnet
COPY . /srv/dpsnet/

RUN mkdir -p /srv/dpsnet/storage/logs \
    && chown -R www-data:www-data /srv/dpsnet \
    && chmod -R 750 /srv/dpsnet \
    && chmod -R 770 /srv/dpsnet/storage

COPY docker/start.sh /usr/local/bin/start.sh
RUN chmod +x /usr/local/bin/start.sh

EXPOSE 80
HEALTHCHECK --interval=30s --timeout=5s --start-period=10s \
  CMD php -r 'exit(@file_get_contents("http://127.0.0.1/health.php") ? 0 : 1);'
CMD ["/usr/local/bin/start.sh"]
