<?php
/**
 * Cart Class - IMPROVED CHECKOUT DISPLAY
 */

if (!defined('ABSPATH')) {
    exit;
}

class KSM_Cart {
    
    public function init() {
        // Cart item display
        add_filter('woocommerce_get_item_data', array($this, 'display_cart_item_samples'), 10, 2);
        
        // Cart item name
        add_filter('woocommerce_cart_item_name', array($this, 'cart_item_name'), 10, 3);
        
        // Cart item price - BELANGRIJK: bereken prijs op basis van geselecteerde samples
        add_filter('woocommerce_before_calculate_totals', array($this, 'update_cart_item_price'), 10, 1);
        
        // Cart item quantity
        add_filter('woocommerce_cart_item_quantity', array($this, 'cart_item_quantity'), 10, 3);
        
        // Cart item remove link
        add_filter('woocommerce_cart_item_remove_link', array($this, 'cart_item_remove_link'), 10, 2);
        
        // Cart item thumbnail
        add_filter('woocommerce_cart_item_thumbnail', array($this, 'cart_item_thumbnail'), 10, 3);
        
        // Prevent quantity change
        add_filter('woocommerce_cart_item_quantity', array($this, 'disable_quantity_change'), 10, 3);
    }
    
    /**
     * Update cart item name to "Kleurstaal" instead of "Kleurstalen Set"
     */
    public function cart_item_name($name, $cart_item, $cart_item_key) {
        if (isset($cart_item['ksm_is_sample']) && $cart_item['ksm_is_sample']) {
            // Als er meerdere samples zijn, toon het aantal
            if (isset($cart_item['ksm_samples']) && is_array($cart_item['ksm_samples'])) {
                $count = count($cart_item['ksm_samples']);
                if ($count == 1) {
                    return 'Kleurstaal';
                } else {
                    return 'Kleurstalen (' . $count . ' stuks)';
                }
            }
            return 'Kleurstaal';
        }
        return $name;
    }
    
    /**
     * Update cart item price based on selected samples
     */
    public function update_cart_item_price($cart) {
        if (is_admin() && !defined('DOING_AJAX')) {
            return;
        }
        
        // Voorkom oneindige loops
        if (did_action('woocommerce_before_calculate_totals') >= 2) {
            return;
        }
        
        foreach ($cart->get_cart() as $cart_item_key => $cart_item) {
            if (isset($cart_item['ksm_is_sample']) && $cart_item['ksm_is_sample']) {
                $total_price = 0;
                
                if (isset($cart_item['ksm_samples']) && is_array($cart_item['ksm_samples'])) {
                    foreach ($cart_item['ksm_samples'] as $sample_id) {
                        // Haal de individuele prijs op voor deze kleurstaal
                        $sample_price = get_post_meta($sample_id, '_ksm_price', true);
                        
                        // Als geen individuele prijs, gebruik standaard
                        if (!$sample_price || $sample_price == '') {
                            $sample_price = get_option('ksm_price_per_sample', 4);
                        }
                        
                        $total_price += floatval($sample_price);
                    }
                }
                
                // Zet de prijs voor dit cart item
                if ($total_price > 0) {
                    $cart_item['data']->set_price($total_price);
                }
            }
        }
    }
    
    /**
     * Display cart item samples - IMPROVED VERSION
     */
    public function display_cart_item_samples($item_data, $cart_item) {
        if (!isset($cart_item['ksm_samples'])) {
            return $item_data;
        }
        
        $samples = array();
        $sample_list = array();
        
        foreach ($cart_item['ksm_samples'] as $sample_id) {
            $sample = get_post($sample_id);
            if ($sample) {
                $sku = get_post_meta($sample_id, '_ksm_sku', true);
                $price = get_post_meta($sample_id, '_ksm_price', true);
                if (!$price) {
                    $price = get_option('ksm_price_per_sample', 4);
                }
                
                // Maak een nette lijst voor weergave
                $sample_name = $sample->post_title;
                if ($sku) {
                    $sample_name .= ' (' . $sku . ')';
                }
                $sample_name .= ' - ' . wc_price($price);
                
                $samples[] = $sample_name;
                $sample_list[] = $sample->post_title;
            }
        }
        
        if (!empty($samples)) {
            // Toon geselecteerde kleurstalen met prijzen
            $item_data[] = array(
                'key' => __('Geselecteerde kleurstalen', 'kleurstalen-manager'),
                'value' => implode(', ', $sample_list),
                'display' => '<div style="line-height: 1.6;">' . implode('<br>', $samples) . '</div>'
            );
            
            // Toon alleen het aantal
            $item_data[] = array(
                'key' => __('Aantal kleurstalen', 'kleurstalen-manager'),
                'value' => count($samples)
            );
            
            // GEEN levertijd meer tonen
        }
        
        return $item_data;
    }
    
    /**
     * Cart item quantity - always 1 for samples
     */
    public function cart_item_quantity($product_quantity, $cart_item_key, $cart_item) {
        if (isset($cart_item['ksm_is_sample']) && $cart_item['ksm_is_sample']) {
            return sprintf('1 <input type="hidden" name="cart[%s][qty]" value="1" />', $cart_item_key);
        }
        return $product_quantity;
    }
    
    /**
     * Custom remove link
     */
    public function cart_item_remove_link($link, $cart_item_key) {
        $cart_item = WC()->cart->get_cart_item($cart_item_key);
        
        if (isset($cart_item['ksm_is_sample']) && $cart_item['ksm_is_sample']) {
            return sprintf(
                '<a href="%s" class="remove remove_from_cart_button" aria-label="%s" data-product_id="%s" data-cart_item_key="%s" data-product_sku="%s">×</a>',
                esc_url(wc_get_cart_remove_url($cart_item_key)),
                __('Verwijder kleurstalen', 'kleurstalen-manager'),
                esc_attr($cart_item['product_id']),
                esc_attr($cart_item_key),
                esc_attr($cart_item['data']->get_sku())
            );
        }
        
        return $link;
    }
    
    /**
     * Cart item thumbnail
     */
    public function cart_item_thumbnail($thumbnail, $cart_item, $cart_item_key) {
        if (isset($cart_item['ksm_samples']) && !empty($cart_item['ksm_samples'])) {
            $colors = array();
            
            // Get first 4 sample colors
            $count = 0;
            foreach ($cart_item['ksm_samples'] as $sample_id) {
                if ($count >= 4) break;
                
                $sample_colors = get_post_meta($sample_id, '_ksm_colors', true);
                if (is_array($sample_colors) && !empty($sample_colors)) {
                    $colors[] = $sample_colors[0];
                    $count++;
                }
            }
            
            if (!empty($colors)) {
                $thumbnail = '<div class="ksm-cart-thumbnail" style="width: 60px; height: 60px; display: grid; grid-template-columns: 1fr 1fr; gap: 2px;">';
                foreach ($colors as $index => $color) {
                    $thumbnail .= '<div style="background: ' . esc_attr($color) . '; border-radius: 4px;"></div>';
                }
                // Fill empty spots
                for ($i = count($colors); $i < 4; $i++) {
                    $thumbnail .= '<div style="background: #f0f0f0; border-radius: 4px;"></div>';
                }
                $thumbnail .= '</div>';
            }
        }
        
        return $thumbnail;
    }
    
    /**
     * Disable quantity change for samples
     */
    public function disable_quantity_change($product_quantity, $cart_item_key, $cart_item) {
        if (isset($cart_item['ksm_is_sample']) && $cart_item['ksm_is_sample']) {
            return '<span class="quantity">1</span>';
        }
        return $product_quantity;
    }
}