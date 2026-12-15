FROM nginxinc/nginx-unprivileged:1.27.2-alpine

COPY --chown=nginx:nginx templates/default.conf.template /etc/nginx/templates/default.conf.template

EXPOSE 8080

HEALTHCHECK --interval=10s --timeout=3s --retries=3 \
  CMD wget -qO- http://127.0.0.1:8080/api/health || exit 1