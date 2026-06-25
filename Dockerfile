FROM php:8.2-fpm-alpine

RUN docker-php-ext-install pdo pdo_mysql

COPY ./api /var/www/html

RUN chown -R www-data:www-data /var/www/html

EXPOSE 9000

CMD ["php-fpm", "-F"]
