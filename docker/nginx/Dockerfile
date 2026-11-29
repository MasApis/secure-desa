# STAGE 1 - Build frontend
FROM node:22-alpine AS frontend

WORKDIR /var/www/html

COPY package*.json ./
RUN npm ci

COPY . .
RUN npm run build

# STAGE 2 - Nginx unprivileged
FROM nginxinc/nginx-unprivileged:stable-alpine

USER root
RUN apk upgrade --no-cache

COPY public /var/www/html/public

COPY --from=frontend /var/www/html/public/build /var/www/html/public/build

COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf

USER 101:101
