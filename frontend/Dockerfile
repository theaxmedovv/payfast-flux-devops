# syntax=docker/dockerfile:1

# 1-bosqich: bog'liqliklar (package-lock.json bo'yicha `npm ci`: versiyalar qotirilgan), tur tekshiruvi va build.
FROM node:22-alpine AS build
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
RUN npm run build

# 2-bosqich (CI): lint va testlar. `docker build --target test frontend`
FROM build AS test
RUN npm run lint && npm run test

# 3-bosqich: statik fayllar va nginx (root'siz, 8080 port). Oxirgi bosqich, shuning uchun
# `docker build frontend` target'siz ham production image beradi.
FROM nginxinc/nginx-unprivileged:stable-alpine AS production
# API_UPSTREAM: /api va /health so'rovlari yuboriladigan manzil (monolit yoki mikroservislar gateway'i).
# Faqat API_ bilan boshlanuvchi o'zgaruvchilar shablonga qo'yiladi, nginx o'zgaruvchilariga tegilmaydi.
ENV API_UPSTREAM=http://host.docker.internal:8080 \
    NGINX_ENVSUBST_FILTER=^API_
COPY nginx/default.conf.template /etc/nginx/templates/default.conf.template
COPY --from=build /app/dist /usr/share/nginx/html
EXPOSE 8080
HEALTHCHECK --interval=15s --timeout=3s --start-period=5s --retries=5 \
  CMD wget -q -O /dev/null http://127.0.0.1:8080/healthz || exit 1
