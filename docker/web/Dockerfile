FROM php:8.2-apache

# Instalar dependencias del sistema y herramientas de compilación
RUN apt-get update && apt-get install -y --no-install-recommends \
        git \
        unzip \
        libcurl4-openssl-dev \
        libssl-dev \
        libz-dev \
        libzip-dev \
    && rm -rf /var/lib/apt/lists/*

# Instalar extensiones PHP básicas
RUN docker-php-ext-install pdo pdo_mysql mysqli curl zip

# Instalar redis (usando PECL, pero con opciones para evitar interacción)
RUN pecl install redis && docker-php-ext-enable redis

# Habilitar módulos de Apache
RUN a2enmod rewrite headers

# Configurar DocumentRoot
ENV APACHE_DOCUMENT_ROOT /var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf

# Permisos y usuario no root (opcional, pero bueno)
RUN chown -R www-data:www-data /var/www/html
USER www-data