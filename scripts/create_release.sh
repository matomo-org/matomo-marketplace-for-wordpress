#!/usr/bin/env bash
VERSION="$1"

wget https://github.com/matomo-org/matomo-marketplace-for-wordpress/archive/live.zip
unzip live.zip
mv matomo-marketplace-for-wordpress-live matomo-marketplace-for-wordpress
zip -r matomo-marketplace-for-wordpress-$VERSION.zip matomo-marketplace-for-wordpress
rm live.zip
rm -rf matomo-marketplace-for-wordpress
scp -p matomo-marketplace-for-wordpress-$VERSION.zip "piwik-builds@origin.matomo.org:/home/piwik-builds/www/builds.piwik.org/"
scp -p matomo-marketplace-for-wordpress-$VERSION.zip "piwik-builds@origin.matomo.org:/home/piwik-builds/www/builds.piwik.org/matomo-marketplace-for-wordpress-latest.zip"
rm matomo-marketplace-for-wordpress-$VERSION.zip

echo "{
    \"name\" : \"Matomo Marketplace for WordPress\",
    \"version\" : \"$VERSION\",
    \"requires_php\" : \"7.4\",
    \"download_url\" : \"https://builds.matomo.org/matomo-marketplace-for-wordpress-latest.zip\",
    \"sections\" : {
        \"description\" : \"Matomo Marketplace for WordPress\"
    }
 }" | ssh piwik-builds@origin.matomo.org -T "cat > www/builds.piwik.org/matomo-marketplace-for-wordpress.json"
