FROM php:8.4-apache
RUN docker-php-ext-install pdo_mysql \
    && php -r 'foreach (["curl", "sodium", "pdo_mysql"] as $ext) { if (!extension_loaded($ext)) exit(1); }'
WORKDIR /srv/cms
COPY ops/apache.conf /etc/apache2/sites-available/000-default.conf
COPY ops/php.ini /usr/local/etc/php/conf.d/cms.ini
COPY ops ops
COPY src src
COPY public public
COPY bin bin
COPY database database
COPY themes themes
COPY plugins plugins
COPY release var
RUN chmod -R a+rX /srv/cms
EXPOSE 10000
CMD ["sh", "-ec", "php bin/integrity.php verify && exec apache2-foreground"]
