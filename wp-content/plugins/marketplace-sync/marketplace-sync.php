<?php
/*
Plugin Name: Marketplace Product Sync
Description: Automatically syncs products from Vendor Sites to the Main Market Site.
Version: 1.0
Author: Antigravity
*/

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Define the Main Site ID (Marketplace Hub)
define( 'MARKETPLACE_MAIN_SITE_ID', 1 );

class Marketplace_Product_Sync {

    public function __construct() {
        // Hook into product save (Sync to Main)
        add_action( 'save_post_product', array( $this, 'sync_product_to_main' ), 10, 3 );
        
        // Hook into Order Payment/Reduction (Sync Stock back to Vendor)
        add_action( 'woocommerce_reduce_order_stock', array( $this, 'sync_stock_reduction_to_vendor' ) );

        // Hook Add to Cart URL to redirect to Main Site if it's a synced product
        add_filter( 'woocommerce_product_add_to_cart_url', array( $this, 'remote_add_to_cart_url' ), 10, 2 );
    }

    /**
     * Syncs new/updated products to the Main Site
     */
    public function sync_product_to_main( $post_id, $post, $update ) {
        if ( get_current_blog_id() === MARKETPLACE_MAIN_SITE_ID ) return;
        if ( wp_is_post_revision( $post_id ) || $post->post_status === 'auto-draft' ) return;

        $product = wc_get_product( $post_id );
        if ( ! $product ) return;

        $price = $product->get_regular_price();
        $sku   = $product->get_sku();
        $image_id = $product->get_image_id();
        $image_url_vendor = $image_id ? wp_get_attachment_url( $image_id ) : '';

        // DATA TO SYNC
        $product_data = array(
            'post_title'   => $post->post_title . ' [Vendor ' . get_current_blog_id() . ']',
            'post_content' => $post->post_content,
            'post_status'  => $post->post_status,
            'post_type'    => 'product',
        );

        // --- SWITCH TO MAIN SITE ---
        switch_to_blog( MARKETPLACE_MAIN_SITE_ID );

        // 1. Handle Image (Simplified: Import URL if not exists, or just store URL meta)
        // For a full implementation, `media_sideload_image` is best but requires loading admin libs.
        // We will store the Vendor Image URL as meta, so the Main Theme can use it if custom coded.
        // Or we can try to insert attachment. (Skipping full media download for prototype speed, using meta).
        
        // 2. Insert/Update Product
        // Check if exists
        $args = array(
            'post_type'  => 'product',
            'meta_query' => array(
                array(
                    'key'   => '_original_post_id',
                    'value' => $post_id,
                ),
                array(
                    'key'   => '_original_blog_id',
                    'value' => get_current_blog_id(),
                )
            )
        );
        $query = new WP_Query( $args );
        
        if ( $query->have_posts() ) {
            $main_post_id = $query->posts[0]->ID;
            $product_data['ID'] = $main_post_id;
            wp_update_post( $product_data );
        } else {
            $main_post_id = wp_insert_post( $product_data );
        }

        if ( ! is_wp_error( $main_post_id ) ) {
            update_post_meta( $main_post_id, '_price', $price );
            update_post_meta( $main_post_id, '_regular_price', $price );
            update_post_meta( $main_post_id, '_sku', $sku . '-V' . get_current_blog_id() ); // Avoid SKU conflict
            update_post_meta( $main_post_id, '_manage_stock', 'yes' );
            update_post_meta( $main_post_id, '_stock', $product->get_stock_quantity() );
            
            update_post_meta( $main_post_id, '_original_blog_id', get_current_blog_id() );
            update_post_meta( $main_post_id, '_original_post_id', $post_id );
            
            if ( $image_url_vendor ) {
                update_post_meta( $main_post_id, '_vendor_image_url', $image_url_vendor );
                // In a real scenario, you'd trigger a background job to download this image to Media Library
            }
        }

        restore_current_blog();
        
        if ( $main_post_id && ! is_wp_error( $main_post_id ) ) {
            update_post_meta( $post_id, '_synced_main_post_id', $main_post_id );
        }
    }

    /**
     * Redirect "Add to Cart" to Main Site
     */
    public function remote_add_to_cart_url( $url, $product ) {
        if ( get_current_blog_id() === MARKETPLACE_MAIN_SITE_ID ) return $url;

        $main_post_id = get_post_meta( $product->get_id(), '_synced_main_post_id', true );
        if ( $main_post_id ) {
            // Assume Main Site is ID 1. If using domain mapping, hardcode the Main Domain is safer
            // or use get_site_url(1).
            return get_site_url( MARKETPLACE_MAIN_SITE_ID ) . '/?add-to-cart=' . $main_post_id;
        }
        return $url;
    }

    /**
     * Reverse Stock Sync: When Order is Paid on Main, reduce Vendor Stock
     */
    public function sync_stock_reduction_to_vendor( $order ) {
        // We are on Main Site (ID 1)
        foreach ( $order->get_items() as $item ) {
            $product = $item->get_product();
            $main_product_id = $product->get_id();
            
            $vendor_blog_id = get_post_meta( $main_product_id, '_original_blog_id', true );
            $vendor_post_id = get_post_meta( $main_product_id, '_original_post_id', true );
            
            if ( $vendor_blog_id && $vendor_post_id ) {
                $qty = $item->get_quantity();
                
                switch_to_blog( $vendor_blog_id );
                
                $vendor_product = wc_get_product( $vendor_post_id );
                if ( $vendor_product && $vendor_product->managing_stock() ) {
                    $new_stock = wc_update_product_stock( $vendor_product, $qty, 'decrease' );
                    // Optional: Sync back the new stock to Main Site to keep them consistent immediately?
                    // The 'save_post' hook might fire if we updated the post, but wc_update_product_stock doesn't always trigger save_post fully.
                }
                
                restore_current_blog();
            }
        }
    }
}

// Hook filter outside class or inside constructor
// Hook filter moved to constructor

new Marketplace_Product_Sync();
