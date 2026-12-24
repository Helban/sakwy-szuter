<?php
/**
 * Title: Filtry toreb
 * Slug: szuter/filters
 * Categories: woocommerce
 * Inserter: no
 * Description: Filtry listy produktów. Atrybuty są wskazane nazwą, bo ich numery różnią się między sklepami.
 *
 * @package SakwySzuter
 */

defined( 'ABSPATH' ) || exit;

$szuter_colour_id   = wc_attribute_taxonomy_id_by_name( 'kolor' );
$szuter_capacity_id = wc_attribute_taxonomy_id_by_name( 'pojemnosc' );
?>
<!-- wp:woocommerce/product-filters {"overlayMode":"mobile"} -->
<div class="wp-block-woocommerce-product-filters wc-block-product-filters"><!-- wp:woocommerce/product-filter-active -->
<div class="wp-block-woocommerce-product-filter-active"><!-- wp:woocommerce/product-filter-removable-chips -->
<div class="wp-block-woocommerce-product-filter-removable-chips wc-block-product-filter-removable-chips"></div>
<!-- /wp:woocommerce/product-filter-removable-chips -->

<!-- wp:woocommerce/product-filter-clear-button -->
<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"tagName":"button","className":"wc-block-product-filter-clear-button is-style-outline"} -->
<div class="wp-block-button wc-block-product-filter-clear-button is-style-outline"><button type="button" class="wp-block-button__link wp-element-button">Wyczyść filtry</button></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
<!-- /wp:woocommerce/product-filter-clear-button --></div>
<!-- /wp:woocommerce/product-filter-active -->

<!-- wp:woocommerce/product-filter-taxonomy {"sortOrder":"menu_order-asc"} -->
<div class="wp-block-woocommerce-product-filter-taxonomy"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Gdzie na rowerze</h3>
<!-- /wp:heading -->

<!-- wp:woocommerce/product-filter-checkbox-list -->
<div class="wp-block-woocommerce-product-filter-checkbox-list wc-block-product-filter-checkbox-list"></div>
<!-- /wp:woocommerce/product-filter-checkbox-list --></div>
<!-- /wp:woocommerce/product-filter-taxonomy -->

<!-- wp:woocommerce/product-filter-attribute {"attributeId":<?php echo (int) $szuter_capacity_id; ?>,"sortOrder":"menu_order-asc"} -->
<div class="wp-block-woocommerce-product-filter-attribute"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Pojemność</h3>
<!-- /wp:heading -->

<!-- wp:woocommerce/product-filter-checkbox-list -->
<div class="wp-block-woocommerce-product-filter-checkbox-list wc-block-product-filter-checkbox-list"></div>
<!-- /wp:woocommerce/product-filter-checkbox-list --></div>
<!-- /wp:woocommerce/product-filter-attribute -->

<!-- wp:woocommerce/product-filter-attribute {"attributeId":<?php echo (int) $szuter_colour_id; ?>,"sortOrder":"menu_order-asc"} -->
<div class="wp-block-woocommerce-product-filter-attribute"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Kolor</h3>
<!-- /wp:heading -->

<!-- wp:woocommerce/product-filter-checkbox-list -->
<div class="wp-block-woocommerce-product-filter-checkbox-list wc-block-product-filter-checkbox-list"></div>
<!-- /wp:woocommerce/product-filter-checkbox-list --></div>
<!-- /wp:woocommerce/product-filter-attribute -->

<!-- wp:woocommerce/product-filter-price -->
<div class="wp-block-woocommerce-product-filter-price"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Cena</h3>
<!-- /wp:heading -->

<!-- wp:woocommerce/product-filter-price-slider -->
<div class="wp-block-woocommerce-product-filter-price-slider wc-block-product-filter-price-slider"></div>
<!-- /wp:woocommerce/product-filter-price-slider --></div>
<!-- /wp:woocommerce/product-filter-price -->

<!-- wp:woocommerce/product-filter-status -->
<div class="wp-block-woocommerce-product-filter-status"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Dostępność</h3>
<!-- /wp:heading -->

<!-- wp:woocommerce/product-filter-checkbox-list -->
<div class="wp-block-woocommerce-product-filter-checkbox-list wc-block-product-filter-checkbox-list"></div>
<!-- /wp:woocommerce/product-filter-checkbox-list --></div>
<!-- /wp:woocommerce/product-filter-status --></div>
<!-- /wp:woocommerce/product-filters -->
