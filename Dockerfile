FROM php:8.3-apache

# Extensão do MySQL para o PHP
RUN docker-php-ext-install pdo_mysql

# Fuso horário e ajustes do PHP
ENV TZ=America/Sao_Paulo
RUN { \
      echo "date.timezone=America/Sao_Paulo"; \
      echo "expose_php=Off"; \
      echo "upload_max_filesize=8M"; \
    } > /usr/local/etc/php/conf.d/barbearia.ini

# Permite que os arquivos .htaccess funcionem (bloqueio do config.php etc.)
RUN a2enmod rewrite headers \
 && sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf

COPY . /var/www/html/
