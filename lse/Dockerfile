FROM php:8.2-apache

RUN docker-php-ext-install mysqli \
    && printf '%s\n' '<Directory /var/www/html/lse>' '    AllowOverride All' '</Directory>' \
        > /etc/apache2/conf-enabled/lse.conf
