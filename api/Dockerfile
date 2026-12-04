FROM php:8.3.14-cli-alpine

# Instala driver PostgreSQL e remove dependências de compilação para manter a imagem enxuta
RUN apk add --no-cache postgresql-dev \
    && docker-php-ext-install pdo_pgsql \
    && apk del postgresql-dev \
    && apk add --no-cache libpq

# Cria usuário não-root (R2)
RUN adduser -D -u 1000 appuser

WORKDIR /app
COPY --chown=appuser:appuser src ./src

USER appuser

EXPOSE 8000

HEALTHCHECK --interval=10s --timeout=3s --start-period=5s --retries=3 \
  CMD wget -qO- http://127.0.0.1:8000/api/health || exit 1

CMD ["php", "-S", "0.0.0.0:8000", "src/index.php"]