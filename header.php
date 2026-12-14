<!DOCTYPE html>
<html <?php language_attributes(); ?> <?php if ( is_admin_bar_showing() ) : ?>class="wpadminbar"<?php endif; ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="google-site-verification" content="vbnqpls9zPvzT9bWcTgYUqmyadFtl2pd7umvuUR4i1w">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Kumbh+Sans:wght@100..900&amp;family=Outfit:wght@100..900&amp;display=swap">
<link rel="stylesheet" href="https://fa672.pages.dev/css/all.min.css">
<link rel="stylesheet" href="<?php echo esc_url( get_theme_file_uri( 'assets/css/general.css' ) ); ?>?ver=<?php echo ionicnet_asset_version( 'assets/css/general.css' ); ?>">
<link rel="stylesheet" href="<?php echo esc_url( get_theme_file_uri( 'assets/css/site.css' ) ); ?>?ver=<?php echo ionicnet_asset_version( 'assets/css/site.css' ); ?>">
<?php wp_head(); ?>
<style>
html .quform-spacer { line-height: 1.4 }
html .quform-spacer br { display: block; content: ""; margin: 0; }
html .quform-success-message { background-color: #F3F3F3; border-left: 5px solid #D80B6E; padding: 2rem; }
</style>
<!-- Google Analytics -->
<script async src="https://www.googletagmanager.com/gtag/js?id=G-20S8CWP0TQ"></script>
<script>window.dataLayer = window.dataLayer || [];function gtag(){dataLayer.push(arguments);}gtag('js', new Date());gtag('config', 'G-20S8CWP0TQ');</script>
<!-- Microsoft Clarity -->
<script>
(function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);})(window, document, "clarity", "script", "ootjpz4qqj");</script>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<header role="banner"> <a href="#main-content" class="skip-to-content"> Skip to main content </a>
 <div class="container pe-lg-5 ps-lg-5">
  <div class="row align-items-center">
   <div class="col text-center text-md-start col-lg-4 mb-4 mb-md-0">
  <a class="ioniclogo block" href="<?php echo esc_url( home_url( '/' ) ); ?>"> ionicNET <i class="fa-solid fa-circle" aria-hidden="true"></i>  </a>
	 <div class="d-block">  An Accessibility-First Company
	   </div>

      <button type="button" class="mobile-menu-button ms-auto" aria-expanded="false" aria-controls="site-nav"> <i class="fa-solid fa-bars" aria-hidden="true"></i> Menu </button>
   </div>

   <div class="col-lg-8 text-center text-md-end">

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
