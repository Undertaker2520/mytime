<?php
/**
 * Title: Logo
 * Slug: mytime/logo
 * Inserter: no
 * Description: Il logo di My Time con il link alla Home, usato nell'header e nel piè di pagina.
 */
?>
<!-- wp:html -->
<a class="mt-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/logo.png' ) ); ?>" alt="ASD MyTime, vai alla Home" width="150" height="150"></a>
<!-- /wp:html -->
