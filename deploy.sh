cd /var/www/html/magento2

bin/magento maintenance:enable

rm -rf var/cache/*
rm -rf var/page_cache/*
rm -rf generated/code/*
rm -rf generated/metadata/*

rm -rf pub/static/adminhtml/*

find pub/static -mindepth 1 ! -name '.htaccess' -delete

php bin/magento setup:di:compile

php bin/magento setup:static-content:deploy -f en_US

php bin/magento cache:flush
php bin/magento cache:clean

chown -R www-data:www-data /var/www/html/magento2

chmod -R 777 /var/www/html/magento2
# find var generated vendor pub/static pub/media app/etc -type f -exec chmod 664 {} \;
# find var generated vendor pub/static pub/media app/etc -type d -exec chmod 775 {} \;

chmod u+x bin/magento

bin/magento maintenance:disable