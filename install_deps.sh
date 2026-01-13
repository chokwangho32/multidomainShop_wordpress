#!/bin/bash
# install_deps.sh
# Optional helper to download WooCommerce if you don't want to use the UI.

mkdir -p wp-content/plugins

echo "Downloading WooCommerce..."
curl -L -o woocommerce.zip https://downloads.wordpress.org/plugin/woocommerce.latest-stable.zip
unzip -o woocommerce.zip -d wp-content/plugins/
rm woocommerce.zip

echo "WooCommerce downloaded to wp-content/plugins/woocommerce."
echo "Please start the containers: docker compose up -d"
