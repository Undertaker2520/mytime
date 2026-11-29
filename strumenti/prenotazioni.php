<?php
/**
 * Prenota online con Events Manager: pagine, impostazioni, le due palestre e una lezione di prova.
 * Solo in locale: wp eval-file strumenti/prenotazioni.php (su OVH le stesse impostazioni si fanno dal pannello, vedi README).
 * Si può rilanciare: aggiorna invece di duplicare.
 */
if ( wp_get_environment_type() !== 'local' ) {
	WP_CLI::error( 'Solo in locale.' );
}
// Events Manager salva luoghi ed eventi solo per un utente con i permessi: il primo amministratore.
$admin = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
wp_set_current_user( (int) $admin[0] );

// Pagine: Events Manager mette da solo l'elenco delle lezioni e l'area personale.
$pagine = array(
	'prenota'             => array( 'Prenota online', 'dbem_events_page' ),
	'le-mie-prenotazioni' => array( 'Le mie prenotazioni', 'dbem_my_bookings_page' ),
);
foreach ( $pagine as $slug => list( $titolo, $opzione ) ) {
	$p  = get_page_by_path( $slug );
	$id = $p ? $p->ID : wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $titolo, 'post_name' => $slug, 'post_content' => '' ), true );
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $id->get_error_message() );
	}
	update_option( $opzione, $id );
	WP_CLI::log( "$slug → $id" );
}

// Prenotazioni: confermate subito, un solo tipo di posto, chi non ha un account lo crea prenotando, niente doppie prenotazioni, disdetta libera.
foreach ( array(
	'dbem_bookings_approval'              => 0,
	'dbem_bookings_tickets_single'        => 1,
	'dbem_bookings_anonymous'             => 1,
	'dbem_bookings_registration_disable'  => 0,
	'dbem_bookings_double'                => 0,
	'dbem_bookings_user_cancellation'     => 1,
	'dbem_gmap_is_active'                 => 0, // niente Google Maps: nessuna risorsa di terze parti (la mappa nostra è in Contatti)
	'dbem_bookings_currency'              => 'EUR',
	'dbem_time_format'                    => 'H:i',
	'dbem_date_format'                    => 'l j F Y',
) as $opzione => $valore ) {
	update_option( $opzione, $valore );
}

// Le due palestre.
function mt_luogo( $nome, $indirizzo, $citta, $lat, $lon ) {
	global $wpdb;
	$id = $wpdb->get_var( $wpdb->prepare( 'SELECT location_id FROM ' . EM_LOCATIONS_TABLE . ' WHERE location_name = %s', $nome ) );
	$l  = new EM_Location( $id ? (int) $id : 0 );
	$l->location_name      = $nome;
	$l->location_address   = $indirizzo;
	$l->location_town      = $citta;
	$l->location_postcode  = '55012';
	$l->location_region    = 'LU';
	$l->location_country   = 'IT';
	$l->location_latitude  = $lat;
	$l->location_longitude = $lon;
	$l->post_status        = 'publish';
	if ( ! $l->save() ) {
		WP_CLI::error( "Luogo $nome: " . implode( ', ', $l->get_errors() ) );
	}
	WP_CLI::log( "$nome → luogo {$l->location_id}" );
	return $l->location_id;
}
$lunata = mt_luogo( 'Palestra di Lunata', 'Via del Casalino 18', 'Lunata, Capannori', 43.8553, 10.5716 );
mt_luogo( 'Palestrina di Camigliano', 'Via delle Pianacce', 'Camigliano, Capannori', 43.8695, 10.6059 );

// Lezione di prova per controllare il flusso; le serie vere si creano dal pannello (Eventi → Aggiungi evento → Ricorrente).
$nome = 'Zumba a Lunata (prova)';
$c    = get_posts( array( 'post_type' => 'event', 'title' => $nome, 'post_status' => 'any', 'numberposts' => 1 ) );
$e    = $c ? em_get_event( $c[0]->ID, 'post_id' ) : new EM_Event();
$e->event_name       = $nome;
$e->post_content     = 'Lezione di prova per controllare le prenotazioni. [DA COMPLETARE: durata delle lezioni e numero di posti]';
$e->event_start_date = '2026-12-01';
$e->event_end_date   = '2026-12-01';
$e->event_start_time = '20:00:00';
$e->event_end_time   = '21:00:00';
$e->location_id      = $lunata;
$e->event_rsvp       = 1;
$e->event_spaces     = 20; // shortcut: 20 posti provvisori, da sostituire con il numero vero
$e->post_status      = 'publish';
$e->force_status     = 'publish';
if ( ! $e->get_tickets()->tickets ) {
	$e->get_tickets()->tickets[] = new EM_Ticket( array( 'ticket_name' => 'Posto', 'ticket_spaces' => 20, 'ticket_price' => 0 ) );
}
if ( ! $e->save() ) {
	WP_CLI::error( 'Lezione: ' . implode( ', ', $e->get_errors() ) );
}
WP_CLI::success( "Lezione di prova {$e->event_id}, posti " . $e->get_spaces() );
