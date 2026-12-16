#!/bin/bash
set -e

mkdir -p /home/saldoup/storage/app/private /home/saldoup/storage/app/public /home/saldoup/storage/framework/cache/data \
    /home/saldoup/storage/framework/sessions /home/saldoup/storage/framework/views \
    /home/saldoup/storage/logs

cp /home/site/wwwroot/azure-nginx.conf /etc/nginx/sites-available/default
nginx -t
service nginx reload
