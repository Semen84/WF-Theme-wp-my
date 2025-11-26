<?php

remove_action( 'woocommerce_before_shop_loop_item', 'woocommerce_template_loop_product_link_open', 10 );

add_action( 'woocommerce_before_shop_loop_item', 'wishlict_woocommerce_template_loop_product_link_open', 10 );

function wishlict_woocommerce_template_loop_product_link_open() {
	global $product;

	if ( ! ( $product instanceof WC_Product ) ) {
		return;
	}

    // Disabling the standard link generation because the link is incorrect on the internal pages.
    
	// $link = apply_filters( 'woocommerce_loop_product_link', get_the_permalink(), $product );
	$link = get_permalink($product->get_id());

	echo '<a href="' . esc_url( $link ) . '" class="woocommerce-LoopProduct-link woocommerce-loop-product__link">';
}