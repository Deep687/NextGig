# Use PHP 8.2 with Apache
FROM php:8.2-apache AS runtime

# Install system dependencies
RUN apt-get update && apt-get install -y \
    git \
    curl \
    unzip \
    zip \
    libpng-dev \
    libjpeg-dev \
    libwebp-dev \
    libmagickwand-dev \
    libheif1 \
    libfreetype6-dev \
    libonig-dev \
    libxml2-dev \
    libpq-dev \
    nodejs \
    npm \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Install PHP extensions
RUN docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install pdo_mysql pdo_pgsql mbstring exif pcntl bcmath gd \
    && pecl install imagick-3.8.0 \
    && docker-php-ext-enable imagick

# Allow Laravel to enforce 25 MiB photos and 5 MiB PDFs, including multipart overhead.
RUN printf 'upload_max_filesize=25M\npost_max_size=32M\n' > "$PHP_INI_DIR/conf.d/nextgig-uploads.ini" \
    && php -r 'exit(ini_get("upload_max_filesize") === "25M" && ini_get("post_max_size") === "32M" && Imagick::queryFormats("HEIC") ? 0 : 1);'

# Profile crops arrive as JPEG and are re-encoded before storage.
RUN php -r 'ob_start(); imagejpeg(imagecreatetruecolor(4, 4)); exit(imagecreatefromstring(ob_get_clean()) ? 0 : 1);'

FROM runtime AS base

# Enable Apache modules
RUN a2enmod rewrite

# Set DocumentRoot to Laravel public folder
RUN sed -i 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf

# Add proper directory permissions for Laravel
RUN echo '<Directory /var/www/html/public>\n    AllowOverride All\n    Require all granted\n</Directory>' >> /etc/apache2/sites-available/000-default.conf

# Set working directory
WORKDIR /var/www/html

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Copy composer files and install dependencies
COPY composer.json composer.lock ./
RUN composer install --no-autoloader --no-scripts --no-dev --prefer-dist

# Copy package files and install Node.js dependencies
COPY package.json package-lock.json ./
RUN npm install

# Copy the rest of the application
COPY . .

# Autoload classes and run build scripts
RUN composer dump-autoload --optimize

# Pusher frontend configuration (public values only)
ARG VITE_PUSHER_APP_KEY
ARG VITE_PUSHER_APP_CLUSTER

ENV VITE_PUSHER_APP_KEY=${VITE_PUSHER_APP_KEY}
ENV VITE_PUSHER_APP_CLUSTER=${VITE_PUSHER_APP_CLUSTER}

RUN npm run build

# Set permissions for Laravel storage and cache
RUN chown -R www-data:www-data storage bootstrap/cache

RUN chmod +x .docker/render-start.sh

# Local docker-compose still uses Apache on 80; Render sets PORT and runs the start script.
EXPOSE 80
CMD ["sh", ".docker/render-start.sh"]
