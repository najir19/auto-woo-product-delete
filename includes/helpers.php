<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

function awpd_get_settings() {
    $defaults = [
        'batch_size'         => 50,
        'force_delete'       => false,
        'status'             => 'any',
        'categories'         => [],
        'exclude_categories' => [],
        'tags_ids'           => [],
        'exclude_tags_ids'   => [],
        'featured_only'      => false,
        'exclude_featured'   => false,
        'older_than_days'    => 0,
        'stock_filter'       => 'any',
        'price_min'          => '',
        'price_max'          => '',
        'skip_if_sold_over'  => 0,
        'image_filter'       => 'any',
        'title_like'         => '',
        'sku_like'           => '',
        'product_type'       => 'any',
    ];
    $opts = get_option( 'awpd_settings', [] );
    return wp_parse_args( $opts, $defaults );
}

function awpd_capability() {
    return current_user_can( 'manage_woocommerce' ) ? 'manage_woocommerce' : 'manage_options';
}

function awpd_terms_hierarchical( $taxonomy, $parent = 0, $prefix = '' ) {
    $items = [];
    $terms = get_terms([
        'taxonomy'   => $taxonomy,
        'hide_empty' => false,
        'orderby'    => 'name',
        'parent'     => $parent,
    ]);
    if ( is_wp_error( $terms ) ) { return $items; }
    foreach ( $terms as $t ) {
        $items[] = [ 'id' => (int) $t->term_id, 'name' => $prefix . $t->name ];
        $items   = array_merge( $items, awpd_terms_hierarchical( $taxonomy, $t->term_id, $prefix . '— ' ) );
    }
    return $items;
}

function awpd_get_product_categories() { return awpd_terms_hierarchical( 'product_cat', 0, '' ); }

function awpd_get_product_tags() {
    $out = [];
    $terms = get_terms([ 'taxonomy' => 'product_tag', 'hide_empty' => false, 'orderby' => 'name' ]);
    if ( ! is_wp_error( $terms ) ) {
        foreach ( $terms as $t ) { $out[] = [ 'id' => (int) $t->term_id, 'name' => $t->name ]; }
    }
    return $out;
}
