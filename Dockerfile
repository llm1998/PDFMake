# =============================================================================
# LaravelPDF - Docker Development Environment
# PHP 8.3 + OpenSSL + Composer
# =============================================================================

FROM php:8.3-cli-bookworm

LABEL maintainer="Lucas Moreli <lucas@moreli.dev>"
LABEL description="PHP 8.3 development environment for LaravelPDF"

# Avoid interactive prompts
ENV DEBIAN_FRONTEND=noninteractive

# Install system dependencies
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    curl \
    unzip \
    zip \
    libzip-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libssl-dev \
    libcurl4-openssl-dev \
    libxml2-dev \
    libonig-dev \
    openssl \
    ca-certificates \
    && rm -rf /var/lib/apt/lists/*

# Install PHP extensions (openssl, mbstring, curl already built-in)
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        gd \
        zip \
        bcmath

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /app

# Copy composer files first (for caching)
COPY composer.json ./

# Install dependencies
RUN composer install --no-interaction --no-scripts --prefer-dist 2>/dev/null || true

# Copy the rest of the project
COPY . .

# Install dependencies (full, with autoload)
RUN composer install --no-interaction --prefer-dist

# Generate test certificates for development
RUN mkdir -p /app/tests/certs && \
    # Root CA
    openssl req -x509 -newkey rsa:2048 -nodes \
        -keyout /app/tests/certs/ca.key \
        -out /app/tests/certs/ca.crt \
        -days 3650 \
        -subj "/C=BR/ST=SP/L=SaoPaulo/O=LaravelPDF Test CA/CN=LaravelPDF Root CA" && \
    # Signer 1 (Certification)
    openssl req -newkey rsa:2048 -nodes \
        -keyout /app/tests/certs/signer1.key \
        -out /app/tests/certs/signer1.csr \
        -subj "/C=BR/ST=SP/L=SaoPaulo/O=LaravelPDF/CN=Signer One" && \
    openssl x509 -req -in /app/tests/certs/signer1.csr \
        -CA /app/tests/certs/ca.crt -CAkey /app/tests/certs/ca.key \
        -CAcreateserial \
        -out /app/tests/certs/signer1.crt \
        -days 3650 -sha256 && \
    # Signer 1 PFX/P12
    openssl pkcs12 -export -legacy \
        -out /app/tests/certs/signer1.pfx \
        -inkey /app/tests/certs/signer1.key \
        -in /app/tests/certs/signer1.crt \
        -certfile /app/tests/certs/ca.crt \
        -passout pass:test1234 && \
    # Signer 2 (Approval)
    openssl req -newkey rsa:2048 -nodes \
        -keyout /app/tests/certs/signer2.key \
        -out /app/tests/certs/signer2.csr \
        -subj "/C=BR/ST=RJ/L=RioDeJaneiro/O=LaravelPDF/CN=Signer Two" && \
    openssl x509 -req -in /app/tests/certs/signer2.csr \
        -CA /app/tests/certs/ca.crt -CAkey /app/tests/certs/ca.key \
        -CAcreateserial \
        -out /app/tests/certs/signer2.crt \
        -days 3650 -sha256 && \
    # Signer 2 PFX/P12
    openssl pkcs12 -export -legacy \
        -out /app/tests/certs/signer2.pfx \
        -inkey /app/tests/certs/signer2.key \
        -in /app/tests/certs/signer2.crt \
        -certfile /app/tests/certs/ca.crt \
        -passout pass:test5678 && \
    # Combined PEM for signer 1 (cert + key in one file)
    cat /app/tests/certs/signer1.crt /app/tests/certs/signer1.key > /app/tests/certs/signer1.pem && \
    cat /app/tests/certs/signer2.crt /app/tests/certs/signer2.key > /app/tests/certs/signer2.pem && \
    # Cleanup CSRs
    rm -f /app/tests/certs/*.csr /app/tests/certs/*.srl

# Default command: run tests
CMD ["vendor/bin/phpunit", "--colors=always"]
