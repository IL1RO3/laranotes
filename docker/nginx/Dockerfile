FROM nginx:1.27-alpine

COPY docker/nginx/nginx.conf /etc/nginx/nginx.conf
# nginx only needs the document root; application code stays in the php image.
COPY public /var/www/html/public

EXPOSE 80