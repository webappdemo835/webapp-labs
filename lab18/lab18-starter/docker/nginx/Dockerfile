ARG IMAGE_NGINX
FROM ${IMAGE_NGINX}
COPY dist/ /usr/share/nginx/html/
COPY nginx/default.conf.template /etc/nginx/templates/default.conf.template
COPY nginx/laravel.inc /etc/nginx/laravel.inc
COPY nginx/locations.inc /etc/nginx/locations.inc
