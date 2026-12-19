# ==============================================================================
# Stage 1: Build Aplikasi Vue.js (versi dikunci, varian Alpine)
# ==============================================================================
FROM node:20.19.6-alpine3.23 AS build-stage

WORKDIR /app

COPY package.json package-lock.json ./

# Gunakan npm ci agar instalasi deterministik mengikuti package-lock.json
RUN npm ci --include=dev

COPY . .

ARG VITE_API_BASE_URL=http://127.0.0.1:8000/api
ENV VITE_API_BASE_URL=$VITE_API_BASE_URL

RUN npm run build

# ==============================================================================
# Stage 2: Web Server Nginx Unprivileged (versi dikunci, varian Alpine, non-root)
# ==============================================================================
FROM nginx/nginx-unprivileged:1.31.11-alpine3.24-slim AS production-stage

# Perbarui paket OS Alpine (menutup CVE busybox/apk terbaru) sebagai root, lalu langsung turun ke USER nginx
USER root
RUN apk upgrade --no-cache \
    && rm -rf /var/cache/apk/*

# Salin konfigurasi Nginx non-privileged (port 8080 + security headers)
COPY --chown=nginx:nginx nginx.conf /etc/nginx/conf.d/default.conf

# Salin hasil build statis dengan kepemilikan langsung ke user nginx (--chown)
COPY --chown=nginx:nginx --from=build-stage /app/dist /usr/share/nginx/html

# Pastikan proses berjalan sebagai user non-root (UID 101: nginx)
USER nginx

EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 \
    CMD wget -qO- http://127.0.0.1:8080/ >/dev/null || exit 1

CMD ["nginx", "-g", "daemon off;"]
