<?php
namespace AWPD\Core;
use WP_Query;

if ( ! defined( 'ABSPATH' ) ) { exit; }

class Deleter {
    private static function build_args( array $a, $all = false ) : array {
        $a = wp_parse_args( $a, [
            'batch_size'=>50,'force_delete'=>false,'status'=>'any',
            'categories'=>[],'exclude_categories'=>[],
            'tags_ids'=>[],'exclude_tags_ids'=>[],
            'featured_only'=>false,'exclude_featured'=>false,
            'older_than_days'=>0,'stock_filter'=>'any',
            'price_min'=>'','price_max'=>'','skip_if_sold_over'=>0,
            'image_filter'=>'any','title_like'=>'','sku_like'=>'',
            'product_type'=>'any'
        ]);

        $status = ('any' === $a['status']) ? ['publish','draft','private','pending'] : $a['status'];

        $tax = [];
        if ( ! empty( $a['categories'] ) )
            $tax[] = ['taxonomy'=>'product_cat','field'=>'term_id','terms'=>array_map('absint',(array)$a['categories']),'operator'=>'IN','include_children'=>true];
        if ( ! empty( $a['exclude_categories'] ) )
            $tax[] = ['taxonomy'=>'product_cat','field'=>'term_id','terms'=>array_map('absint',(array)$a['exclude_categories']),'operator'=>'NOT IN','include_children'=>true];
        if ( ! empty( $a['tags_ids'] ) )
            $tax[] = ['taxonomy'=>'product_tag','field'=>'term_id','terms'=>array_map('absint',(array)$a['tags_ids']),'operator'=>'IN'];
        if ( ! empty( $a['exclude_tags_ids'] ) )
            $tax[] = ['taxonomy'=>'product_tag','field'=>'term_id','terms'=>array_map('absint',(array)$a['exclude_tags_ids']),'operator'=>'NOT IN'];
        if ( ! empty( $a['product_type'] ) && 'any' !== $a['product_type'] )
            $tax[] = ['taxonomy'=>'product_type','field'=>'slug','terms'=>[ sanitize_title($a['product_type']) ]];
        if ( count($tax) > 1 ) $tax['relation'] = 'AND';

        $meta = [];
        if ( $a['featured_only'] ) {
            $meta[] = ['key'=>'_featured','value'=>'yes','compare'=>'='];
        } elseif ( $a['exclude_featured'] ) {
            $meta[] = ['relation'=>'OR', ['key'=>'_featured','compare'=>'NOT EXISTS'], ['key'=>'_featured','value'=>'yes','compare'=>'!='] ];
        }
        if ( 'outofstock' === $a['stock_filter'] ) $meta[] = ['key'=>'_stock_status','value'=>'outofstock','compare'=>'='];
        elseif ( 'zerostock' === $a['stock_filter'] ) $meta[] = ['key'=>'_stock','value'=>0,'type'=>'NUMERIC','compare'=>'='];
        if ( $a['price_min'] !== '' ) $meta[] = ['key'=>'_regular_price','value'=>floatval($a['price_min']),'type'=>'NUMERIC','compare'=>'>='];
        if ( $a['price_max'] !== '' ) $meta[] = ['key'=>'_regular_price','value'=>floatval($a['price_max']),'type'=>'NUMERIC','compare'=>'<='];
        if ( ! empty( $a['skip_if_sold_over'] ) ) $meta[] = ['relation'=>'OR', ['key'=>'total_sales','compare'=>'NOT EXISTS'], ['key'=>'total_sales','value'=>absint($a['skip_if_sold_over']),'type'=>'NUMERIC','compare'=>'<='] ];
        if ( 'with' === $a['image_filter'] ) $meta[] = ['key'=>'_thumbnail_id','compare'=>'EXISTS'];
        elseif ( 'without' === $a['image_filter'] ) $meta[] = ['key'=>'_thumbnail_id','compare'=>'NOT EXISTS'];
        if ( ! empty( $a['sku_like'] ) ) $meta[] = ['key'=>'_sku','value'=>$a['sku_like'],'compare'=>'LIKE'];

        $date = [];
        if ( $a['older_than_days'] > 0 ) $date[] = ['column'=>'post_date','before'=>absint($a['older_than_days']).' days ago','inclusive'=>true];

        $s = ''; $cols = [];
        if ( ! empty( $a['title_like'] ) ) { $s = $a['title_like']; $cols = ['post_title']; }

        $pp = $all ? -1 : max(1, min(500, absint($a['batch_size'])));

        return [
            'post_type'=>'product','posts_per_page'=>$pp,'post_status'=>$status,'fields'=>'ids',
            'orderby'=>'ID','order'=>'ASC','no_found_rows'=>true,'update_post_term_cache'=>false,'update_post_meta_cache'=>false,
            'tax_query'=>$tax,'meta_query'=>$meta,'date_query'=>$date,'s'=>$s,'search_columns'=>$cols
        ];
    }

    public static function count( array $a ) : int {
        $q = new WP_Query( self::build_args( $a, true ) );
        return count( $q->posts );
    }

    public static function ids( array $a, int $limit = 2000 ) : array {
        $a['batch_size'] = min(500, $limit);
        $q = new WP_Query( self::build_args( $a ) );
        return $q->posts;
    }

    public static function run( array $a ) : array {
        $q = new WP_Query( self::build_args( $a ) );
        $ids = $q->posts;
        if ( empty( $ids ) ) return ['found'=>0,'deleted'=>0,'ids'=>[]];
        $deleted = 0;
        foreach ( $ids as $post_id ) {
            if ( ! empty( $a['force_delete'] ) ) {
                $attachments = get_attached_media( '', $post_id );
                foreach ( $attachments as $att ) { wp_delete_attachment( $att->ID, true ); }
                $ok = wp_delete_post( $post_id, true );
            } else {
                $ok = wp_trash_post( $post_id );
            }
            if ( $ok ) $deleted++;
        }
        return ['found'=>count($ids),'deleted'=>$deleted,'ids'=>$ids];
    }
}
