<!DOCTYPE html>
<html <?php language_attributes(); ?> <?php if ( is_admin_bar_showing() ) : ?>class="wpadminbar"<?php endif; ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta http-equiv="x-ua-compatible" content="ie=edge,chrome=1">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="google-site-verification" content="vbnqpls9zPvzT9bWcTgYUqmyadFtl2pd7umvuUR4i1w" />
<link rel="stylesheet" href="<?php echo get_template_directory_uri(); ?>/assets/css/general.css?ver=1.0c<?php echo time(); ?>">
<link rel="stylesheet" href="<?php echo get_template_directory_uri(); ?>/assets/css/site.css?ver=1.0.0g<?php //echo time(); ?>">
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
<script type="text/javascript">
(function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);})(window, document, "clarity", "script", "ootjpz4qqj");</script>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<header role="banner"> <a href="#main-content" class="skip-to-content"> Skip to main content </a>
 <div class="container pe-lg-5 ps-lg-5">
  <div class="row align-items-center">
   <div class="col text-center text-md-start col-lg-4 mb-4 mb-md-0">
  <a class="ioniclogo block" href="<?php echo esc_url( home_url( '/' ) ); ?>"> ionicNET <i class="fa-solid fa-circle"></i>  </a>
	 <div class="d-block">  An Accessibility-First Company
	   </div>
    
      <button class="mobile-menu-button ms-auto" aria-label="Toggle menu"> <i class="fa-solid fa-bars"></i> Menu </button>
   </div>
   
   <div class="col-lg-8 text-center text-md-end">
  
    <?php
    wp_nav_menu( [
     'theme_location' => 'navbar',
     'container' => 'nav',
     'container_class' => 'nav-menu',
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
