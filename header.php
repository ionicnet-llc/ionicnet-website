<!DOCTYPE html>
<html <?php language_attributes(); ?> <?php if ( is_admin_bar_showing() ) : ?>class="wpadminbar"<?php endif; ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="google-site-verification" content="vbnqpls9zPvzT9bWcTgYUqmyadFtl2pd7umvuUR4i1w">
<?php ionic_bundle_css(); // production.css: styles.css + fonts + module stylesheets + site.css, one file (inc/js-bundle) ?>
<?php wp_head(); ?>
<!-- Google Analytics -->
<script async src="https://www.googletagmanager.com/gtag/js?id=G-20S8CWP0TQ"></script>
<script>window.dataLayer = window.dataLayer || [];function gtag(){dataLayer.push(arguments);}gtag('js', new Date());gtag('config', 'G-20S8CWP0TQ');</script>
<!-- Microsoft Clarity -->
<script>
(function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);})(window, document, "clarity", "script", "ootjpz4qqj");</script>
</head>
<body <?php body_class( 'ionic-website' ); ?>>
<?php wp_body_open(); ?>
<header role="banner"> <a href="#main-content" class="skip-to-content"> Skip to main content </a>
 <div class="ion-container ion-pe-lg-5 ion-ps-lg-5">
  <div class="ion-row ion-align-items-center">
   <div class="ion-col ion-text-center ion-text-md-start ion-col-lg-4 ion-mb-3 ion-mb-md-0">
  <a class="ioniclogo block" href="<?php echo esc_url( home_url( '/' ) ); ?>"> ionicNET <i class="fa-solid fa-circle" aria-hidden="true"></i>  </a>
	 <div class="ion-d-block">  An Accessibility-First Company
	   </div>

      <button type="button" class="mobile-menu-button ion-ms-auto" aria-expanded="false" aria-controls="site-nav"> <i class="fa-solid fa-bars" aria-hidden="true"></i> Menu </button>
   </div>

   <div class="ion-col-lg-8 ion-text-center ion-text-md-end">

    <?php
    wp_nav_menu( [
     'theme_location' => 'navbar',
     'container' => 'nav',
     'container_class' => 'nav-menu',
     'container_id' => 'site-nav',
     'container_aria_label' => 'Main navigation',
     'menu_class' => 'menu-list',
     'walker' => new Custom_Aria_Walker(),
    ] );
    ?>
   </div>
  </div>
 </div>
</header>
<main role="main" id="main-content" tabindex="-1">
