<?php
/**
 * Custom Professional Product Content Template
 *
 * Enhanced product loop item with color swatches,
 * professional styling, and improved user experience.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 9.4.0
 */

defined( 'ABSPATH' ) || exit;

global $product;

// Check if the product is a valid WooCommerce product and ensure its visibility before proceeding.
if ( ! is_a( $product, WC_Product::class ) || ! $product->is_visible() ) {
	return;
}


$product_color = "";
?>

<li <?php wc_product_class( 'professional-product-item', $product ); ?>>
	<div class="professional-product-card">
		
		<?php
		/**
		 * Hook: woocommerce_before_shop_loop_item.
		 *
		 * @hooked woocommerce_template_loop_product_link_open - 10
		 */
		do_action( 'woocommerce_before_shop_loop_item' );
		?>

		<!-- Color Swatch (replaces product thumbnail) -->
		<div class="product-color-container">
			<div class="product-color-div product-color-front" style="background-color: <?php echo esc_attr($product_color); ?>;"></div>
			<div class="product-color-div product-color-back" style="background-color: <?php echo esc_attr($product_color); ?>;"></div>
			
			<!-- Product Badges -->
			<div class="product-badges">
				<?php if ($product->is_on_sale()) : ?>
					<span class="badge sale-badge">
						<i class="fas fa-tag"></i>
						SALE
					</span>
				<?php endif; ?>
				
				<?php if (!$product->is_in_stock()) : ?>
					<span class="badge stock-badge">
						<i class="fas fa-times"></i>
						LOPPU
					</span>
				<?php endif; ?>
				
				<?php if ($product->is_featured()) : ?>
					<span class="badge featured-badge">
						<i class="fas fa-star"></i>
						SUOSITTU
					</span>
				<?php endif; ?>
			</div>
		</div>

		<!-- Professional Product Content -->
		<div class="professional-product-content">
			
			<!-- Product Title -->
			<div class="professional-product-title">
				<?php
				/**
				 * Hook: woocommerce_shop_loop_item_title.
				 *
				 * @hooked woocommerce_template_loop_product_title - 10
				 */
				do_action( 'woocommerce_shop_loop_item_title' );
				?>
			</div>

			<!-- Professional Dual Price Display -->
			<div class="professional-pricing-container">
				<div class="pricing-card primary-pricing">
					<h3>Edullisin Levyhinta</h3>
					<div class="price-display">
						<?php echo $product->get_price_html(); ?>
						<span class="price-unit">/levy</span>
					</div>
				</div>
				<div class="pricing-card secondary-pricing">
					<h3>Edullisin neliöhinta</h3>
					<div class="price-display">
						<?php 
						$price = $product->get_price();
						if ($price) {
							echo wc_price($price);
						}
						?>
						<span class="price-unit">/m²</span>
					</div>
				</div>
			</div>

		</div>

		<?php
		/**
		 * Hook: woocommerce_after_shop_loop_item.
		 *
		 * @hooked woocommerce_template_loop_product_link_close - 5
		 */
		remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10 );
		do_action( 'woocommerce_after_shop_loop_item' );
		?>
		
		<!-- Quote Request Button -->
		<div class="product-quote-request">
			<button class="quote-request-btn btn btn-primary">
				<i class="fas fa-file-invoice"></i> Jätä tarjouspyyntö
			</button>
		</div>

	</div>
</li>

