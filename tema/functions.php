<?php
defined( 'ABSPATH' ) || exit;

// Twenty Twenty-Five carica solo il proprio style.css: il nostro va aggiunto.
add_action(
	'wp_enqueue_scripts',
	function () {
		// La versione è la data di modifica del file: ogni cambiamento svuota la cache dei browser.
		wp_enqueue_style( 'mytime', get_stylesheet_uri(), array(), (string) filemtime( get_stylesheet_directory() . '/style.css' ) );
	}
);

// Script della mappa solo nelle pagine che la contengono (Corsi, Sedi e orari, Contatti): nel resto del sito niente JavaScript nostro.
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( is_singular() && false !== strpos( (string) get_post_field( 'post_content', get_queried_object_id() ), 'mt-mappa' ) ) {
			wp_enqueue_style( 'leaflet', get_theme_file_uri( 'assets/leaflet/leaflet.css' ), array(), '1.9.4' );
			wp_enqueue_script( 'leaflet', get_theme_file_uri( 'assets/leaflet/leaflet.js' ), array(), '1.9.4', array( 'strategy' => 'defer', 'in_footer' => true ) );
			$file = get_stylesheet_directory() . '/assets/js/mappa.js';
			wp_enqueue_script( 'mytime-mappa', get_theme_file_uri( 'assets/js/mappa.js' ), array( 'leaflet' ), (string) filemtime( $file ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		}
	}
);

// Contatore dei numeri grandi, solo nelle pagine con il pattern "Numeri" (oggi la Home).
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( is_singular() && false !== strpos( (string) get_post_field( 'post_content', get_queried_object_id() ), 'mt-numero-cifra' ) ) {
			$file = get_stylesheet_directory() . '/assets/js/contatore.js';
			wp_enqueue_script( 'mytime-contatore', get_theme_file_uri( 'assets/js/contatore.js' ), array(), (string) filemtime( $file ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		}
	}
);

// Events Manager 7: la finestra di prenotazione nuova ha frasi non ancora tradotte in italiano. Si traducono qui finché non arriva la traduzione ufficiale.
add_filter(
	'gettext_events-manager',
	function ( $tradotto, $testo ) {
		static $it = array(
			'Book now'                  => 'Prenota',
			'Choose a date'             => 'Scegli la data',
			'Choose a date and time'    => 'Scegli data e ora',
			'Complete booking'          => 'Conferma la prenotazione',
			'%1$d of %2$d places left'  => '%1$d posti liberi su %2$d',
			'%d places left'            => '%d posti liberi',
			'Thank you, %s'             => 'Grazie, %s',
			'Your booking is confirmed' => 'La prenotazione è confermata',
			'Booking details'           => 'Dettagli della prenotazione',
			'Contact'                   => 'Contatto',
			'Privacy policy'            => 'Privacy',
			'Booking #%d'               => 'Prenotazione n. %d',
		);
		return ( $tradotto === $testo && isset( $it[ $testo ] ) ) ? $it[ $testo ] : $tradotto;
	},
	10,
	2
);
add_filter(
	'ngettext_events-manager',
	function ( $tradotto, $singolare, $plurale, $n ) {
		if ( '%d place left' === $singolare && ( $tradotto === $singolare || $tradotto === $plurale ) ) {
			return 1 === (int) $n ? '%d posto libero' : '%d posti liberi';
		}
		return $tradotto;
	},
	10,
	4
);

// Pagine di solo testo: colonna di lettura centrata (vedi style.css, .mt-pagina-testo).
add_filter(
	'body_class',
	function ( $classi ) {
		if ( is_page( array( 'privacy', 'fit-and-walk', 'my-time-focus', 'my-time-performance', 'fabiana', 'thomas' ) ) ) {
			$classi[] = 'mt-pagina-testo';
		}
		return $classi;
	}
);

// Solo la prima immagine della pagina (la foto dell'Apertura o della prima scheda) si carica subito; le altre quando servono.
add_filter(
	'wp_omit_loading_attr_threshold',
	function () {
		return 1;
	}
);

// Categoria "My Time" nell'inseritore dei blocchi: i soci trovano i pattern del sito tutti insieme.
add_action(
	'init',
	function () {
		register_block_pattern_category( 'mytime', array( 'label' => 'My Time' ) );
	}
);
