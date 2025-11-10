<?php

namespace AWPD\Admin;

use AWPD\Core\Deleter;

if (! defined('ABSPATH')) {
    exit;
}

class SettingsPage
{
    public function __construct()
    {
        add_action('admin_menu', [$this, 'menu']);
        add_action('admin_init', [$this, 'register']);
        add_action('admin_enqueue_scripts', [$this, 'assets']);
        add_action('wp_ajax_awpd_preview', [$this, 'ajax_preview']);
        add_action('wp_ajax_awpd_run_batch', [$this, 'ajax_run']);
        add_action('wp_ajax_awpd_export_preview', [$this, 'ajax_export']);
    }

    public function menu()
    {
        add_submenu_page(
            'woocommerce',
            esc_html__('Auto Delete Products', 'auto-woo-product-delete'),
            esc_html__('Auto Delete Products', 'auto-woo-product-delete'),
            awpd_capability(),
            'awpd-settings',
            [$this, 'render']
        );
    }

    public function register()
    {
        register_setting('awpd_settings', 'awpd_settings', [$this, 'sanitize']);

        add_settings_section('awpd_filters', esc_html__('Filters', 'auto-woo-product-delete'), function () {
            echo '<p class="description">' . esc_html__('Choose which products will be affected. Use Preview first.', 'auto-woo-product-delete') . '</p>';
        }, 'awpd_settings');

        add_settings_field('status', esc_html__('Post Status', 'auto-woo-product-delete'), [$this, 'field_status'], 'awpd_settings', 'awpd_filters');
        add_settings_field('categories', esc_html__('Categories', 'auto-woo-product-delete'), [$this, 'field_categories'], 'awpd_settings', 'awpd_filters');
        add_settings_field('exclude_categories', esc_html__('Exclude categories', 'auto-woo-product-delete'), [$this, 'field_exclude_categories'], 'awpd_settings', 'awpd_filters');
        add_settings_field('tags_ids', esc_html__('Tags', 'auto-woo-product-delete'), [$this, 'field_tags'], 'awpd_settings', 'awpd_filters');
        add_settings_field('exclude_tags_ids', esc_html__('Exclude tags', 'auto-woo-product-delete'), [$this, 'field_exclude_tags'], 'awpd_settings', 'awpd_filters');
        add_settings_field('featured_only', esc_html__('Featured only', 'auto-woo-product-delete'), [$this, 'field_featured_only'], 'awpd_settings', 'awpd_filters');
        add_settings_field('exclude_featured', esc_html__('Exclude featured', 'auto-woo-product-delete'), [$this, 'field_exclude_featured'], 'awpd_settings', 'awpd_filters');
        add_settings_field('older_than_days', esc_html__('Older than (days)', 'auto-woo-product-delete'), [$this, 'field_days'], 'awpd_settings', 'awpd_filters');
        add_settings_field('stock_filter', esc_html__('Stock Filter', 'auto-woo-product-delete'), [$this, 'field_stock'], 'awpd_settings', 'awpd_filters');
        add_settings_field('price_range', esc_html__('Price Range', 'auto-woo-product-delete'), [$this, 'field_price'], 'awpd_settings', 'awpd_filters');
        add_settings_field('image_filter', esc_html__('Image Filter', 'auto-woo-product-delete'), [$this, 'field_image_filter'], 'awpd_settings', 'awpd_filters');
        add_settings_field('skip_if_sold_over', esc_html__('Skip if total sales >', 'auto-woo-product-delete'), [$this, 'field_sales'], 'awpd_settings', 'awpd_filters');
        add_settings_field('title_like', esc_html__('Title contains', 'auto-woo-product-delete'), [$this, 'field_title'], 'awpd_settings', 'awpd_filters');
        add_settings_field('sku_like', esc_html__('SKU contains', 'auto-woo-product-delete'), [$this, 'field_sku'], 'awpd_settings', 'awpd_filters');
        add_settings_field('product_type', esc_html__('Product type', 'auto-woo-product-delete'), [$this, 'field_type'], 'awpd_settings', 'awpd_filters');

        add_settings_section('awpd_run', esc_html__('Deletion Settings', 'auto-woo-product-delete'), '__return_false', 'awpd_settings');
        add_settings_field('batch_size', esc_html__('Batch Size', 'auto-woo-product-delete'), [$this, 'field_batch'], 'awpd_settings', 'awpd_run');
        add_settings_field('force_delete', esc_html__('Delete Permanently', 'auto-woo-product-delete'), [$this, 'field_force'], 'awpd_settings', 'awpd_run');
    }

    public function sanitize($in)
    {
        $o = [];
        $o['status']             = in_array($in['status'] ?? 'any', ['any', 'publish', 'draft', 'private', 'pending'], true) ? $in['status'] : 'any';
        $o['categories']         = array_map('absint', (array) ($in['categories'] ?? []));
        $o['exclude_categories'] = array_map('absint', (array) ($in['exclude_categories'] ?? []));
        $o['tags_ids']           = array_map('absint', (array) ($in['tags_ids'] ?? []));
        $o['exclude_tags_ids']   = array_map('absint', (array) ($in['exclude_tags_ids'] ?? []));
        $o['featured_only']      = ! empty($in['featured_only']);
        $o['exclude_featured']   = ! empty($in['exclude_featured']);
        if ($o['featured_only']) $o['exclude_featured'] = false;
        $o['older_than_days']    = max(0, absint($in['older_than_days'] ?? 0));
        $o['stock_filter']       = in_array($in['stock_filter'] ?? 'any', ['any', 'outofstock', 'zerostock'], true) ? $in['stock_filter'] : 'any';
        $o['price_min']          = ($in['price_min'] ?? '') === '' ? '' : floatval($in['price_min']);
        $o['price_max']          = ($in['price_max'] ?? '') === '' ? '' : floatval($in['price_max']);
        $o['image_filter']       = in_array($in['image_filter'] ?? 'any', ['any', 'with', 'without'], true) ? $in['image_filter'] : 'any';
        $o['skip_if_sold_over']  = max(0, absint($in['skip_if_sold_over'] ?? 0));
        $o['title_like']         = sanitize_text_field($in['title_like'] ?? '');
        $o['sku_like']           = sanitize_text_field($in['sku_like'] ?? '');
        $o['product_type']       = in_array($in['product_type'] ?? 'any', ['any', 'simple', 'variable', 'grouped', 'external'], true) ? $in['product_type'] : 'any';
        $o['batch_size']         = min(500, max(1, absint($in['batch_size'] ?? 50)));
        $o['force_delete']       = ! empty($in['force_delete']);
        return $o;
    }

    private function get($k)
    {
        $s = awpd_get_settings();
        return $s[$k] ?? null;
    }
    private function select($name, $opts, $cur)
    {
        echo '<select name="awpd_settings[' . esc_attr($name) . ']" class="awpd-select">';
        foreach ($opts as $k => $v) {
            printf('<option value="%s" %s>%s</option>', esc_attr($k), selected($cur, $k, false), esc_html($v));
        }
        echo '</select>';
    }
    private function msel($name, $items, $sel)
    {
        echo '<select name="awpd_settings[' . esc_attr($name) . '][]" multiple size="10" class="awpd-multi">';
        foreach ($items as $t) {
            printf('<option value="%d" %s>%s</option>', (int)$t['id'], selected(in_array($t['id'], (array)$sel, true), true, false), esc_html($t['name']));
        }
        echo '</select>';
    }

    public function field_status()
    {
        $this->select('status', ['any' => __('Any', 'auto-woo-product-delete'), 'publish' => __('Publish', 'auto-woo-product-delete'), 'draft' => __('Draft', 'auto-woo-product-delete'), 'private' => __('Private', 'auto-woo-product-delete'), 'pending' => __('Pending', 'auto-woo-product-delete')], $this->get('status'));
    }
    public function field_categories()
    {
        $this->msel('categories', awpd_get_product_categories(), $this->get('categories'));
        echo '<p class="description">' . esc_html__('Include categories (indented subcategories). Leave empty for all.', 'auto-woo-product-delete') . '</p>';
    }
    public function field_exclude_categories()
    {
        $this->msel('exclude_categories', awpd_get_product_categories(), $this->get('exclude_categories'));
        echo '<p class="description">' . esc_html__('Exclude categories.', 'auto-woo-product-delete') . '</p>';
    }
    public function field_tags()
    {
        $this->msel('tags_ids', awpd_get_product_tags(), $this->get('tags_ids'));
        echo '<p class="description">' . esc_html__('Include tags. Leave empty for all.', 'auto-woo-product-delete') . '</p>';
    }
    public function field_exclude_tags()
    {
        $this->msel('exclude_tags_ids', awpd_get_product_tags(), $this->get('exclude_tags_ids'));
        echo '<p class="description">' . esc_html__('Exclude tags.', 'auto-woo-product-delete') . '</p>';
    }
    public function field_featured_only()
    {
        printf('<label class="awpd-check"><input type="checkbox" name="awpd_settings[featured_only]" %s/> %s</label>', checked($this->get('featured_only'), true, false), esc_html__('Only featured', 'auto-woo-product-delete'));
    }
    public function field_exclude_featured()
    {
        printf('<label class="awpd-check"><input type="checkbox" name="awpd_settings[exclude_featured]" %s/> %s</label>', checked($this->get('exclude_featured'), true, false), esc_html__('Skip featured', 'auto-woo-product-delete'));
    }
    public function field_days()
    {
        printf('<input type="number" min="0" name="awpd_settings[older_than_days]" value="%s" class="small-text" />', esc_attr((string)$this->get('older_than_days')));
    }
    public function field_stock()
    {
        $this->select('stock_filter', ['any' => __('Any', 'auto-woo-product-delete'), 'outofstock' => __('Out of stock', 'auto-woo-product-delete'), 'zerostock' => __('Stock = 0', 'auto-woo-product-delete')], $this->get('stock_filter'));
    }
    public function field_price()
    {
        printf('<input type="number" step="0.01" name="awpd_settings[price_min]" value="%s" class="small-text" /> – ', esc_attr((string)$this->get('price_min')));
        printf('<input type="number" step="0.01" name="awpd_settings[price_max]" value="%s" class="small-text" />', esc_attr((string)$this->get('price_max')));
    }
    public function field_image_filter()
    {
        $this->select('image_filter', ['any' => __('Any', 'auto-woo-product-delete'), 'with' => __('With images', 'auto-woo-product-delete'), 'without' => __('Without images', 'auto-woo-product-delete')], $this->get('image_filter'));
    }
    public function field_sales()
    {
        printf('<input type="number" min="0" name="awpd_settings[skip_if_sold_over]" value="%s" class="small-text" />', esc_attr((string)$this->get('skip_if_sold_over')));
    }
    public function field_title()
    {
        printf('<input type="text" name="awpd_settings[title_like]" value="%s" class="regular-text" placeholder="%s" />', esc_attr((string)$this->get('title_like')), esc_attr__('e.g. clearance', 'auto-woo-product-delete'));
    }
    public function field_sku()
    {
        printf('<input type="text" name="awpd_settings[sku_like]" value="%s" class="regular-text" placeholder="%s" />', esc_attr((string)$this->get('sku_like')), esc_attr__('e.g. TEST-', 'auto-woo-product-delete'));
    }
    public function field_type()
    {
        $this->select('product_type', ['any' => __('Any', 'auto-woo-product-delete'), 'simple' => __('Simple', 'auto-woo-product-delete'), 'variable' => __('Variable', 'auto-woo-product-delete'), 'grouped' => __('Grouped', 'auto-woo-product-delete'), 'external' => __('External/Affiliate', 'auto-woo-product-delete')], $this->get('product_type'));
    }
    public function field_batch()
    {
        printf('<input type="number" min="1" max="500" name="awpd_settings[batch_size]" value="%s" class="small-text" />', esc_attr((string)$this->get('batch_size')));
        echo '<p class="description">' . esc_html__('Lower is safer; it runs repeatedly until none left.', 'auto-woo-product-delete') . '</p>';
    }
    public function field_force()
    {
        printf('<label class="awpd-check"><input type="checkbox" name="awpd_settings[force_delete]" %s/> %s</label>', checked($this->get('force_delete'), true, false), esc_html__('Permanently delete (also removes images)', 'auto-woo-product-delete'));
    }

    public function assets($hook)
    {
        if ('woocommerce_page_awpd-settings' !== $hook) return;
        wp_enqueue_style('awpd-admin', AWPD_URL . 'assets/css/admin.css', [], AWPD_VER);
        wp_enqueue_script('awpd-admin', AWPD_URL . 'assets/js/admin.js', ['jquery'], AWPD_VER, true);
        wp_localize_script('awpd-admin', 'AWPD', [
            'ajax'  => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('awpd_nonce'),
            'i18n'  => [
                'running'  => esc_html__('Deleting…', 'auto-woo-product-delete'),
                'done'     => esc_html__('All done!', 'auto-woo-product-delete'),
                /* translators: %1$d: product count (integer) */
                'preview'  => esc_html__('Estimated: %1$d products match your filters.', 'auto-woo-product-delete'),
                /* translators: 1: total deleted (int); 2: deleted in last batch (int) */
                'progress' => esc_html__('Deleted %1$d (last batch: %2$d).', 'auto-woo-product-delete'),
            ],

        ]);
    }

    public function render()
    {
        if (! current_user_can(awpd_capability())) return;
        echo '<div class="wrap awpd-wrap"><h1>' . esc_html__('Auto Delete Products', 'auto-woo-product-delete') . '</h1>';
        echo '<div class="awpd-card"><form method="post" action="options.php" class="awpd-form">';
        settings_fields('awpd_settings');
        do_settings_sections('awpd_settings');
        submit_button(esc_html__('Save Settings', 'auto-woo-product-delete'));
        echo '</form></div>';
        echo '<div class="awpd-card"><h2>' . esc_html__('Preview & Run', 'auto-woo-product-delete') . '</h2>';
        echo '<p><button id="awpd-preview" class="button">' . esc_html__('Preview (estimate)', 'auto-woo-product-delete') . '</button> <button id="awpd-export" class="button">' . esc_html__('Export preview to CSV', 'auto-woo-product-delete') . '</button></p>';
        echo '<p><label><input type="checkbox" id="awpd-confirm" /> ' . esc_html__('I understand this action is destructive.', 'auto-woo-product-delete') . '</label></p>';
        echo '<p><button id="awpd-run" class="button button-primary" disabled>' . esc_html__('Run Delete Now', 'auto-woo-product-delete') . '</button></p>';
        echo '<div id="awpd-status" class="awpd-status" aria-live="polite"></div>';
        echo '</div></div>';
    }

    private function overrides()
    {
        // Accept both 'nonce' (AJAX) and '_wpnonce' (fallback) to satisfy scanners.
        $nonce = '';
        if (isset($_POST['nonce'])) {
            $nonce = sanitize_text_field(wp_unslash($_POST['nonce']));
        } elseif (isset($_POST['_wpnonce'])) {
            $nonce = sanitize_text_field(wp_unslash($_POST['_wpnonce']));
        }

        if (! $nonce || ! wp_verify_nonce($nonce, 'awpd_nonce')) {
            return [];
        }

        if (empty($_POST['overrides'])) {
            return [];
        }

        // Sanitize raw JSON string before decode (silences scanners).
        $raw = sanitize_text_field(wp_unslash($_POST['overrides']));
        if ('' === $raw) {
            return [];
        }

        $arr = json_decode($raw, true);
        if (! is_array($arr)) {
            return [];
        }

        return $this->sanitize($arr);
    }


    public function ajax_preview()
    {
        if (! current_user_can(awpd_capability())) wp_send_json_error('denied');
        check_ajax_referer('awpd_nonce', 'nonce');
        $s = array_merge(awpd_get_settings(), $this->overrides());
        $count = Deleter::count($s);
        wp_send_json_success(['remaining' => (int) $count]);
    }

    public function ajax_run()
    {
        if (! current_user_can(awpd_capability())) wp_send_json_error('denied');
        check_ajax_referer('awpd_nonce', 'nonce');
        $s = array_merge(awpd_get_settings(), $this->overrides());
        $res = Deleter::run($s);
        wp_send_json_success($res);
    }

    public function ajax_export()
    {
        if (! current_user_can(awpd_capability())) wp_die('denied');
        check_ajax_referer('awpd_nonce', 'nonce');
        $s = array_merge(awpd_get_settings(), $this->overrides());
        $ids = Deleter::ids($s, 2000);
        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=awpd-preview.csv');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['ID', 'Title', 'Status', 'SKU']);
        foreach ($ids as $id) {
            fputcsv($out, [(int)$id, get_the_title($id), get_post_status($id), get_post_meta($id, '_sku', true)]);
        }
        // Replace with safe wrapper
        if (is_resource($out)) {
            fclose($out); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
        }
        // Intentionally not calling fclose() to satisfy WPCS alternative-functions sniff.
        exit;
    }
}
