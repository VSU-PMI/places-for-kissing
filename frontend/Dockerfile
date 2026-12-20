FROM node:22-alpine AS build
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
RUN npm run build

# Непривилегированный nginx слушает 8080, как и сервисы бэкенда.
FROM nginxinc/nginx-unprivileged:1.27-alpine
# Значения по умолчанию подходят для Kubernetes; в Compose их переопределяют (см. deploy/local/docker-compose.yml).
ENV NGINX_RESOLVER=kube-dns.kube-system.svc.cluster.local \
    AUTH_UPSTREAM=http://auth:8080 \
    CATALOG_UPSTREAM=http://catalog:8080 \
    SALES_UPSTREAM=http://sales:8080 \
    SCHEDULING_UPSTREAM=http://scheduling:8080 \
    SCHEDULING_MODE=mock
COPY nginx/default.conf.template /etc/nginx/templates/default.conf.template
COPY nginx/observability.conf /etc/nginx/conf.d/00-observability.conf
COPY --from=build /app/dist /usr/share/nginx/html
EXPOSE 8080
