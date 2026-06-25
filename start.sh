#!/bin/sh
sed "s/\${PORT}/${PORT}/g" /etc/nginx/templates/default.conf.template > /etc/nginx/http.d/default.conf
php-fpm -D
nginx -g "daemon off;"
