# Local Environment Setup Guide

## Prerequisites
- Docker & Docker Compose installed.
- Host file modification access (for mocking domains).

## 1. Start the Environment
Run the following command in this directory:
```bash
docker compose up -d
```

## 2. Host Configuration
To simulate the "Separate Domain" vs "Main Domain" locally, add the following to your `/etc/hosts` file (requires sudo):

```
127.0.0.1   main.localhost
127.0.0.1   vendor1.localhost
127.0.0.1   vendor2.localhost
```

## 3. WordPress Multisite Installation
1. Open [http://main.localhost](http://main.localhost).
2. Follow the standard WordPress installation.
3. Once logged in, go to `Tools -> Network Setup`.
4. Choose **Sub-domains** install.
5. Update `wp-config.php` and `.htaccess` if prompted (though our Docker config pre-sets some constants, you may need to complete the steps).
   *Note: Our `docker-compose.yml` sets `WP_ALLOW_MULTISITE` and `MULTISITE` to true, so you might see the Network Setup usage immediately.*

## 4. Install Plugins (Crucial)
1.  **WooCommerce**: Install via Dashboard (`Plugins -> Add New`) or download from [wordpress.org](https://wordpress.org/plugins/woocommerce/).
    *   *Note*: The provided code is an *addon* to WooCommerce. You must have WooCommerce installed and Network Activated first.
2.  **Marketplace Sync**: The custom code is located in `wp-content/plugins/marketplace-sync`. Go to Plugins and activate "Marketplace Product Sync" (Network Activate).

## 5. Testing logic
- **Main Site**: http://main.localhost
- **Vendor Site 1**: Create a new site in Network Admin with address `vendor1`. It should be accessible at http://vendor1.localhost.
