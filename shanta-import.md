cd /var/www/html/residential/backend
php artisan shanta:import                    # content + ~2,133 image
php artisan shanta:import-icons              # amenity SVG icon
php artisan projects:canonicalize
php artisan projects:fix-coords
php artisan home:canonicalize --download     # home page video (~20 MB)
php artisan pages:canonicalize
php artisan news:canonicalize
php artisan forms:install                    # Contact/Landowners/Clients form

sudo chown -R www-data:www-data storage
php artisan optimize:clear && php artisan optimize