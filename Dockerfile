# Optional: run on Render.com (Docker) or any container host. Needs an external MySQL database.
FROM php:8.3-apache
RUN docker-php-ext-install pdo_mysql && a2enmod rewrite headers \
 && sed -i 's#/var/www/html#/var/www/html/public#g' /etc/apache2/sites-available/000-default.conf
WORKDIR /var/www/html
COPY . .
RUN rm -f .htaccess \
 && mkdir -p storage/logs storage/cache \
 && php database/install.php --sqlite \
 && chown -R www-data:www-data storage
ENV LOG_TO_STDERR=1
EXPOSE 80
