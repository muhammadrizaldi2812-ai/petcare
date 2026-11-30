FROM php:8.2-apache

RUN docker-php-ext-install pdo_mysql mysqli \
    && a2enmod rewrite headers

WORKDIR /var/www/html
COPY . /var/www/html

RUN sed -i 's/\r$//' /var/www/html/docker-entrypoint.sh \
    && chmod +x /var/www/html/docker-entrypoint.sh \
    && mkdir -p /var/www/html/uploads/hewan /var/www/html/uploads/pembayaran \
    && chown -R www-data:www-data /var/www/html

CMD ["/var/www/html/docker-entrypoint.sh"]
