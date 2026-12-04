######
# BASE STAGE
######
FROM php:8.5-fpm AS base
ENV COMPOSER_MEMORY_LIMIT=-1

# Add the github script to easy install-php-extensions
ADD --chmod=0755 https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/

RUN install-php-extensions pdo_mysql zip ctype iconv xsl gd intl

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

RUN echo "memory_limit=1G" > /usr/local/etc/php/conf.d/memory_limit.ini
RUN echo "post_max_size=256M" > /usr/local/etc/php/conf.d/post_max_size.ini
RUN echo "upload_max_filesize=256M" > /usr/local/etc/php/conf.d/upload_max_filesize.ini


######
# COMPOSER INSTALL STAGE
######
FROM base AS composer-install

WORKDIR /var/www/html
COPY composer.json composer.lock ./
RUN composer install --no-scripts


######
# DEV STAGE PHP
######
FROM base AS dev

RUN install-php-extensions xdebug
COPY docker/xdebug.ini /usr/local/etc/php/conf.d/

# Chrome for Testing and its matching driver, used by Panther.
ARG CHROME_VERSION=158.0.8127.91
RUN apt-get update && apt-get install -y --no-install-recommends \
    unzip libasound2 libatk-bridge2.0-0 libatk1.0-0 libcairo2 libcups2 libdbus-1-3 \
    libdrm2 libgbm1 libglib2.0-0 libnspr4 libnss3 libpango-1.0-0 libx11-6 libx11-xcb1 \
    libxcb1 libxcomposite1 libxdamage1 libxext6 libxfixes3 libxkbcommon0 \
    libxrandr2 && \
    curl -fsSL "https://storage.googleapis.com/chrome-for-testing-public/${CHROME_VERSION}/linux64/chrome-linux64.zip" -o /tmp/chrome.zip && \
    curl -fsSL "https://storage.googleapis.com/chrome-for-testing-public/${CHROME_VERSION}/linux64/chromedriver-linux64.zip" -o /tmp/chromedriver.zip && \
    unzip -q /tmp/chrome.zip -d /opt && \
    unzip -q /tmp/chromedriver.zip -d /opt && \
    ln -s /opt/chrome-linux64/chrome /usr/local/bin/google-chrome && \
    ln -s /opt/chromedriver-linux64/chromedriver /usr/local/bin/chromedriver && \
    rm -rf /tmp/chrome.zip /tmp/chromedriver.zip /var/lib/apt/lists/*
ENV PANTHER_CHROME_BINARY=/usr/local/bin/google-chrome

# Install Symfony CLI
RUN curl -sS https://get.symfony.com/cli/installer | bash && \
    mv /root/.config/symfony-cli/bin/symfony /usr/local/bin/symfony

ARG USER_ID=1000
ARG GROUP_ID=1000

USER root

COPY user_entry_point.sh /user_entry_point.sh
RUN chmod +x /user_entry_point.sh
RUN /user_entry_point.sh ${USER_ID} ${GROUP_ID}

#switch to the good user
USER ${USER_ID}:${GROUP_ID}

######
# DEV STAGE NODE
######
FROM node:22 AS node-dev

ARG USER_ID=1000
ARG GROUP_ID=1000

USER root

COPY user_entry_point.sh /user_entry_point.sh
RUN chmod +x /user_entry_point.sh
RUN /user_entry_point.sh ${USER_ID} ${GROUP_ID}

#switch to the good user
USER ${USER_ID}:${GROUP_ID}

FROM node:22 AS node

WORKDIR /app

COPY . .

RUN npm install && \
    npm run build && \
    rm -rf node_modules


######
# caddy
######
FROM caddy:2.11 AS caddy

COPY Caddyfile /etc/caddy/Caddyfile

FROM eclipse-temurin:17-jre AS allure
ARG ALLURE_VERSION=2.46.1
RUN apt-get update && apt-get install -y --no-install-recommends curl ca-certificates && \
    curl -fsSL "https://repo.maven.apache.org/maven2/io/qameta/allure/allure-commandline/${ALLURE_VERSION}/allure-commandline-${ALLURE_VERSION}.tgz" -o /tmp/allure.tgz && \
    tar -xzf /tmp/allure.tgz -C /opt && \
    ln -s "/opt/allure-${ALLURE_VERSION}" /opt/allure && \
    rm /tmp/allure.tgz && rm -rf /var/lib/apt/lists/*
WORKDIR /work
ENTRYPOINT ["/opt/allure/bin/allure"]

