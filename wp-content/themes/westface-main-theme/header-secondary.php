<?php

/**
 * Header template for Westface Child Theme (Secondary)
 *
 * @package WordPress
 * @subpackage westface-child
 */
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>

<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="profile" href="https://gmpg.org/xfn/11">
    <?php wp_head(); ?>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body <?php body_class(); ?>>
    <?php wp_body_open(); ?>

    <div id="page" class="site">
        <header id="masthead" class="site-header">
            <div class="container header-container">
                <div class="site-branding">
                    <?php if (has_custom_logo()) : ?>
                        <?php the_custom_logo(); ?>
                    <?php else : ?>
                        <h1 class="site-title">
                            <a href="<?php echo esc_url(home_url('/')); ?>" rel="home">
                                <?php bloginfo('name'); ?>
                            </a>
                        </h1>
                    <?php endif; ?>

                    <?php
                    // Показываем кнопку SHOP только на страницах WooCommerce
                    $show_shop_label = false;

                    if (class_exists('WooCommerce')) {
                        // Проверяем, находимся ли мы на страницах WooCommerce
                        if (
                            is_woocommerce() ||
                            is_cart() ||
                            is_checkout() ||
                            is_account_page() ||
                            strpos($_SERVER['REQUEST_URI'], '/shop/') !== false ||
                            strpos($_SERVER['REQUEST_URI'], '/suosikkeihin/') !== false ||
                            strpos($_SERVER['REQUEST_URI'], '/vertailukori/') !== false
                        ) {
                            $show_shop_label = true;
                        }
                    }
                    ?>
                    <?php if ($show_shop_label) : ?>
                        <a href="<?php echo esc_url(home_url('/shop')); ?>" class="shop-label">SHOP</a>
                    <?php endif; ?>
                </div>

                <nav id="site-navigation" class="main-navigation">
                    <button class="menu-toggle" aria-controls="secondary-menu" aria-expanded="false">
                        <i class="fas fa-bars"></i>
                    </button>

                    <div class="main-menu-container">
                        <?php
                        wp_nav_menu(array(
                            'theme_location' => 'secondary',
                            'menu_id'        => 'secondary-menu',
                            'menu_class'     => 'main-menu',
                            'container'      => false,
                            'depth'          => 5,
                            'fallback_cb'    => function () {
                                echo '<ul class="main-menu">';
                                echo '<li><a href="' . esc_url(admin_url('nav-menus.php')) . '">Create a menu</a></li>';
                                echo '</ul>';
                            },
                        ));
                        ?>

                        <div class="header-cart">
                            <?php if (class_exists('WooCommerce')) {
                                westface_add_header_cart();
                            } ?>
                        </div>
                    </div>
                </nav>
            </div>
        </header>

        <div id="content" class="site-content">
