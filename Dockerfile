FROM debian:12

# Herramientas
RUN apt-get update && apt-get install -y \
    git \
    curl \
    unzip \
    zip \
    xz-utils \
    lsb-release \
    ca-certificates \
    apt-transport-https \
    gnupg \
    libatomic1 \
    && rm -rf /var/lib/apt/lists/*

# Instalación de PHP 8.4 y extensiones
RUN curl -sSLo /tmp/debsuryorg-archive-keyring.deb \
        https://packages.sury.org/debsuryorg-archive-keyring.deb \
    && dpkg -i /tmp/debsuryorg-archive-keyring.deb \
    && sh -c 'echo "deb [signed-by=/usr/share/keyrings/debsuryorg-archive-keyring.gpg] https://packages.sury.org/php/ $(lsb_release -sc) main" > /etc/apt/sources.list.d/php.list' \
    && apt-get update \
    && apt-get install -y \
        php8.4 \
        php8.4-cli \
        php8.4-common \
        php8.4-mbstring \
        php8.4-xml \
        php8.4-bcmath \
        php8.4-curl \
        php8.4-zip \
        php8.4-pgsql \
        php8.4-gd \
        php8.4-opcache \
    && rm -rf /var/lib/apt/lists/* \
    && rm -f /tmp/debsuryorg-archive-keyring.deb

# Instalación de Composer
COPY --from=composer:2.10.3 /usr/bin/composer /usr/local/bin/composer

# Instalación de Node.js 24 LTS y npm
COPY --from=node:24.21.0-bookworm-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:24.21.0-bookworm-slim /usr/local/lib/node_modules/npm /usr/local/lib/node_modules/npm
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx \
    && node --version \
    && npm --version

# Usuario sin privilegios para ejecutar Laravel
ARG UID=1000
ARG GID=1000

RUN groupadd --gid ${GID} app \
    && useradd --uid ${UID} --gid ${GID} \
       --create-home --shell /bin/bash app \
    && mkdir -p /var/www/html/storage \
                /var/www/html/bootstrap/cache \
    && chown -R app:app /var/www/html/storage \
                        /var/www/html/bootstrap/cache \
    && chown app:app /var/www/html

# Directorio de trabajo dentro del contenedor
WORKDIR /var/www/html

# Ejecutar los comandos dentro del contenedor como usuario normal
USER app

CMD ["bash"] 