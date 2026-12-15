FROM node:22.12.0-alpine AS builder
WORKDIR /app
COPY package.json ./
RUN npm install && npm install --no-save @rolldown/binding-linux-x64-musl
COPY . .
RUN npm run build

FROM nginxinc/nginx-unprivileged:1.27.2-alpine
COPY --chown=nginx:nginx nginx.spa.conf /etc/nginx/conf.d/default.conf
COPY --from=builder --chown=nginx:nginx /app/dist /usr/share/nginx/html
EXPOSE 8080

HEALTHCHECK --interval=15s --timeout=3s --retries=3 \
  CMD wget -qO- http://127.0.0.1:8080/ || exit 1