<?php
/*
Template Name: Contact
*/
get_header(); ?>
<style>
    .hero-section {
            background: url('<?php echo get_template_directory_uri(); ?>/images/modern.png') center / cover;
    }
</style>
<link rel="stylesheet" id="contact-page-styles" href="<?php echo get_template_directory_uri(); ?>/css/contact-page.css" type="text/css" media="all">
<section class="hero-section">
    <div class="hero-overlay"></div>
</section>
<div id="primary" class="content-area contact-page-area">
    <main id="main" class="site-main" role="main">
        <h1>Ota yhteyttä</h1>
        <div class="contact-page-container">
            <div class="contact-column-left">
                <h2>Täältä löydät meidät</h2>
                <div class="company-contact-block">
                    <p><span>Pääkonttori:</span></p>
                    <p>Westface Oy</p>
                    <p>Pulttitie 20, 00880 Helsinki, Finland</p>
                    <p><span>Puhelinnumero:</span></p><p> <a href="tel:358503389430">+358 (0)50 338 9430</a></p>
                    <p><span>Sähköposti:</span></p><p> <a href="mailto:timo.lassinen@westface.fi">timo.lassinen@westface.fi</a></p>
                </div>
            </div>
            <div class="contact-column-right">
                <h2>Voit myös jättää lomakkeen:</h2>
                <?php echo do_shortcode('[contact-form-7 id="72022f9" title="Ota yhteyttä"]'); ?>
            </div>
        </div>
    </main><!-- .site-main -->
</div><!-- .content-area -->

<?php get_footer(); ?>
