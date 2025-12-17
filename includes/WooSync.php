<?php
namespace EZE_LMS;

use WC_Product_Simple;

if (!defined('ABSPATH')) exit;

class WooSync {

  public static function sync_course_product($course_id) {

    if (!class_exists('WooCommerce')) return;

    $product_id = get_post_meta($course_id, '_eze_wc_product_id', true);

    $product = $product_id
      ? wc_get_product($product_id)
      : new WC_Product_Simple();

    if (!$product) {
      $product = new WC_Product_Simple();
    }

    $product->set_name(get_the_title($course_id));
    $product->set_status('publish');
    $product->set_catalog_visibility('visible');
    $product->set_virtual(true);
    $product->set_downloadable(false);

    $regular = get_post_meta($course_id, '_eze_price_regular', true);
    $sale    = get_post_meta($course_id, '_eze_price_sale', true);

    if ($regular !== '') {
      $product->set_regular_price($regular);
    }

    if ($sale !== '') {
      $product->set_sale_price($sale);
    }

    $product->save();

    update_post_meta($course_id, '_eze_wc_product_id', $product->get_id());
    update_post_meta($product->get_id(), '_eze_course_id', $course_id);
  }
}
