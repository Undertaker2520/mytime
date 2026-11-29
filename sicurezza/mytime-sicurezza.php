<?php
/**
 * Plugin Name: My Time – Sicurezza
 * Description: Protezioni del sito ASD My Time: XML-RPC spento, nomi utente non scopribili, aggiornamenti automatici, niente modifica dei file dal pannello, meta description dai riassunti.
 * Version: 0.1.0
 * Author: Nicholas Barsanti
 * Author URI: https://nicholasbarsanti.it
 * Requires at least: 6.7
 * Requires PHP: 7.4
 */

defined( 'ABSPATH' ) || exit;

// Niente editor dei file di temi e plugin in WP Admin.
defined( 'DISALLOW_FILE_EDIT' ) || define( 'DISALLOW_FILE_EDIT', true );

// Aggiornamenti automatici: core (anche le versioni maggiori), plugin e temi.
add_filter( 'allow_major_auto_core_updates', '__return_true' );
add_filter( 'auto_update_plugin', '__return_true' );
add_filter( 'auto_update_theme', '__return_true' );

// XML-RPC spento, pingback compresi. Su Apache xmlrpc.php è anche bloccato da .htaccess.
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter( 'xmlrpc_methods', '__return_empty_array' );

// Enumerazione degli utenti: nessuna strada pubblica porta ai nomi utente.
add_action(
	'template_redirect',
	function () {
		if ( is_author() ) { // Copre anche ?author=1, prima del redirect canonico di WordPress.
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	},
	1
);
add_filter(
	'rest_endpoints',
	function ( $endpoints ) {
		if ( ! is_user_logged_in() ) {
			unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
		}
		return $endpoints;
	}
);
add_filter(
	'wp_sitemaps_add_provider',
	function ( $provider, $name ) {
		return 'users' === $name ? false : $provider;
	},
	10,
	2
);
add_filter(
	'oembed_response_data',
	function ( $data ) {
		unset( $data['author_name'], $data['author_url'] );
		return $data;
	}
);
// Stesso messaggio per nome utente sbagliato e password sbagliata.
add_filter(
	'authenticate',
	function ( $user ) {
		if ( is_wp_error( $user ) && array_intersect( $user->get_error_codes(), array( 'invalid_username', 'invalid_email', 'incorrect_password' ) ) ) {
			return new WP_Error( 'authentication_failed', '<strong>Errore:</strong> nome utente o password non corretti.' );
		}
		return $user;
	},
	99
);
// "Password dimenticata" con un utente inesistente risponde come se l'email fosse partita.
add_action(
	'lostpassword_post',
	function ( $errors, $user_data ) {
		if ( ! $user_data && ! $errors->has_errors() ) {
			wp_safe_redirect( add_query_arg( 'checkemail', 'confirm', wp_login_url() ) );
			exit;
		}
	},
	10,
	2
);

// Niente script delle emoji sul sito pubblico: crea un worker blob: (bloccato dalla CSP) e può caricare immagini da s.w.org.
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
remove_action( 'embed_head', 'print_emoji_detection_script' );
remove_action( 'enqueue_embed_scripts', 'wp_enqueue_emoji_styles' );

// Niente commenti né pingback: il sito non raccoglie dati personali (decisione dell'associazione).
add_filter( 'comments_open', '__return_false' );
add_filter( 'pings_open', '__return_false' );

// Mai Google Fonts, nemmeno quelli che un plugin carica in amministrazione (es. UpdraftPlus).
add_filter(
	'style_loader_src',
	function ( $src ) {
		return false === strpos( (string) $src, 'fonts.googleapis.com' ) ? $src : false;
	}
);
add_filter(
	'wp_resource_hints',
	function ( $urls ) {
		return array_filter(
			$urls,
			function ( $url ) {
				return false === strpos( is_array( $url ) ? (string) ( $url['href'] ?? '' ) : (string) $url, 'fonts.googleapis.com' );
			}
		);
	}
);

// Meta description dal riassunto di pagine e articoli (pannello "Riassunto" nell'editor).
add_action(
	'init',
	function () {
		add_post_type_support( 'page', 'excerpt' );
	}
);
add_action(
	'wp_head',
	function () {
		if ( is_singular() && has_excerpt() ) {
			printf( '<meta name="description" content="%s">' . "\n", esc_attr( wp_strip_all_tags( get_the_excerpt() ) ) );
		}
	},
	1
);

/*
 * Prenota online (Events Manager).
 */

// Nel modulo di prenotazione: dichiarazione obbligatoria (maggiorenne, o genitore che prenota per un minore) e un campo trappola per i bot.
add_action(
	'em_booking_form_after_user_details',
	function () {
		?>
		<p class="mt-dichiarazione">
			<label><input type="checkbox" name="mt_dichiarazione" value="1" required> Ho almeno 18 anni, oppure sono il genitore e prenoto per mio figlio o mia figlia (scrivi il suo nome nel commento).</label>
		</p>
		<p class="mt-trappola" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden">
			<label>Lascia vuoto <input type="text" name="mt_sito" value="" tabindex="-1" autocomplete="off"></label>
		</p>
		<?php
	}
);
add_filter(
	'em_booking_validate',
	function ( $valida, $booking ) {
		if ( ! empty( $_REQUEST['mt_sito'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- il modulo ha già il nonce di Events Manager
			$booking->add_error( 'Prenotazione non riuscita. Riprova oppure chiamaci.' );
			return false;
		}
		if ( empty( $_REQUEST['mt_dichiarazione'] ) && ! is_user_logged_in() ) { // phpcs:ignore WordPress.Security.NonceVerification
			$booking->add_error( 'Conferma di avere almeno 18 anni oppure di prenotare come genitore.' );
			return false;
		}
		return $valida;
	},
	10,
	2
);

// Chi si iscrive prenotando non usa il pannello di WordPress: niente barra in alto e niente wp-admin (rimanda alle sue prenotazioni).
add_filter(
	'show_admin_bar',
	function ( $mostra ) {
		return current_user_can( 'edit_posts' ) ? $mostra : false;
	}
);
add_action(
	'admin_init',
	function () {
		if ( ! current_user_can( 'edit_posts' ) && ! wp_doing_ajax() && ! ( defined( 'DOING_CRON' ) && DOING_CRON ) ) {
			wp_safe_redirect( home_url( '/le-mie-prenotazioni/' ) );
			exit;
		}
	}
);
