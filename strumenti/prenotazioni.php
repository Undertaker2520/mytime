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
	'dbem_search_form_geo'                => 0, // niente ricerca "Vicino a…" (semplice e avanzata): usa Google
	'dbem_search_form_geo_advanced'       => 0,
	'dbem_gmap_is_active'                 => 0, // niente Google Maps: nessuna risorsa di terze parti (la mappa nostra è in Contatti)
	'dbem_bookings_currency'              => 'EUR',
	'dbem_time_format'                    => 'H:i',
	'dbem_date_format'                    => 'l j F Y',
) as $opzione => $valore ) {
	update_option( $opzione, $valore );
}

// Email all'utente, in italiano semplice e firmate dall'associazione (non dall'amministratore).
// Il benvenuto non contiene la password: si sceglie con il link "password dimenticata".
$mie   = home_url( '/le-mie-prenotazioni/' );
$firma = "\n\nA presto!\nASD MyTime\nTelefono e WhatsApp: Fabiana 347 2177602 · Thomas 345 1584374";
foreach ( array(
	'dbem_bookings_email_confirmed_subject'    => 'Prenotazione confermata: #_EVENTNAME',
	'dbem_bookings_email_confirmed_body'       => "Ciao #_BOOKINGNAME,\nla tua prenotazione è confermata.\n\nLezione: #_EVENTNAME\nQuando: #_EVENTDATES, #_EVENTTIMES\nDove: #_BOOKINGLOCATION\nPosti: #_BOOKINGSPACES\n\nSe non puoi venire, disdici da qui: $mie$firma",
	'dbem_bookings_email_cancelled_subject'    => 'Prenotazione disdetta: #_EVENTNAME',
	'dbem_bookings_email_cancelled_body'       => "Ciao #_BOOKINGNAME,\nla tua prenotazione per #_EVENTNAME (#_EVENTDATES, #_EVENTTIMES) è stata disdetta.\n\nPer prenotare un'altra lezione: " . home_url( '/prenota/' ) . $firma,
	'dbem_bookings_email_registration_subject' => 'Il tuo account su ASD MyTime',
	'dbem_bookings_email_registration_body'    => "Ciao,\nprenotando hai creato un account sul sito di ASD MyTime con il nome utente %username%.\n\nPer scegliere la tua password apri questo link e scrivi la tua email: " . wp_lostpassword_url() . "\n\nCon l'account vedi e disdici le tue prenotazioni qui: $mie$firma",
) as $opzione => $valore ) {
	update_option( $opzione, $valore );
}
// Niente pubblicità del plugin in fondo alle email.
global $wpdb;
foreach ( $wpdb->get_col( "SELECT option_name FROM $wpdb->options WHERE option_name LIKE 'dbem\_%email%body'" ) as $opzione ) {
	$testo = (string) get_option( $opzione );
	$pulito = preg_replace( '#[\s\-]*(<br\s*/?>[\s\-]*)*Powered by Events Manager - https://wp-events-plugin\.com\s*$#', '', $testo );
	if ( $pulito !== $testo ) {
		update_option( $opzione, $pulito );
	}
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
$lunata     = mt_luogo( 'Palestra di Lunata', 'Via del Casalino 18', 'Lunata, Capannori', 43.8553, 10.5716 );
$camigliano = mt_luogo( 'Palestrina di Camigliano', 'Via delle Pianacce', 'Camigliano, Capannori', 43.8695, 10.6059 );

// Serie settimanali dal 1° dicembre 2026 al 30 aprile 2027 (gli stessi orari delle tabelle in Sedi e orari).
// Giorni: 1 lunedì, 2 martedì, 3 mercoledì, 4 giovedì, 5 venerdì; giorni diversi alla stessa ora nella stessa serie.
// shortcut: 45 minuti e 20 posti sono provvisori ([DA COMPLETARE] in README); cambiarli dal pannello, serie per serie.
$serie = array(
	array( 'Allenamento funzionale', $camigliano, 'Camigliano', '1', '19:30' ),
	array( 'Allenamento funzionale', $camigliano, 'Camigliano', '3', '20:15' ),
	array( 'Zumba', $camigliano, 'Camigliano', '2,5', '18:30' ),
	array( 'Pilates', $camigliano, 'Camigliano', '2,4', '19:15' ),
	array( 'Pilates', $camigliano, 'Camigliano', '2,4', '20:00' ),
	array( 'Aerofantasy', $camigliano, 'Camigliano', '3', '19:30' ),
	array( 'Aerofantasy', $camigliano, 'Camigliano', '5', '19:15' ),
	array( 'HIIT GAG', $lunata, 'Lunata', '1', '21:00' ),
	array( 'Step GAG', $lunata, 'Lunata', '2', '19:00' ),
	array( 'Zumba', $lunata, 'Lunata', '2,4', '20:00' ),
	array( 'GAG', $lunata, 'Lunata', '4', '19:00' ),
	array( 'Tonificazione', $lunata, 'Lunata', '4', '20:45' ),
);
global $wpdb;
foreach ( $serie as list( $corso, $luogo, $paese, $giorni, $ora ) ) {
	$nome   = "$corso a $paese";
	$inizio = "$ora:00";
	$fine   = gmdate( 'H:i:s', strtotime( "2000-01-01 $inizio" ) + 45 * MINUTE_IN_SECONDS );
	// Già creata: non la tocco, per non perdere le prenotazioni.
	if ( $wpdb->get_var( $wpdb->prepare( 'SELECT event_id FROM ' . EM_EVENTS_TABLE . " WHERE event_type = 'recurring' AND event_name = %s AND event_start_time = %s", $nome, $inizio ) ) ) {
		WP_CLI::log( "$nome $ora: c'è già" );
		continue;
	}
	$e = new EM_Event();
	$e->event_name       = $nome;
	$e->post_content     = "Lezione di $corso nella palestra di $paese. [DA COMPLETARE: durata delle lezioni e numero di posti]";
	$e->event_type       = 'recurring';
	$e->event_start_date = '2026-12-01';
	$e->event_end_date   = '2027-04-30';
	$e->event_start_time = $inizio;
	$e->event_end_time   = $fine;
	$e->location_id      = $luogo;
	$e->event_rsvp       = 1;
	$e->event_spaces     = 20;
	$e->post_status      = 'publish';
	$e->force_status     = 'publish';
	$e->get_recurrence_sets()->add_empty_set();
	$r             = $e->get_recurrence_set();
	$r->start_date = '2026-12-01';
	$r->end_date   = '2027-04-30';
	$r->start_time = $inizio;
	$r->end_time   = $fine;
	$r->freq       = 'weekly';
	$r->interval   = 1;
	$r->byday      = $giorni;
	$r->duration   = 0;
	$e->get_tickets()->tickets[] = new EM_Ticket( array( 'ticket_name' => 'Posto', 'ticket_spaces' => 20, 'ticket_price' => 0 ) );
	if ( ! $e->save() ) {
		WP_CLI::error( "$nome $ora: " . implode( ', ', $e->get_errors() ) );
	}
	// Da codice Events Manager 7 non copia il posto sulle lezioni (lo fa solo dal pannello): lo aggiungo io, collegato a quello della serie.
	// e lascia le lezioni senza stato attivo, cioè non prenotabili.
	$wpdb->update( EM_EVENTS_TABLE, array( 'event_active_status' => 1 ), array( 'recurrence_set_id' => $r->recurrence_set_id ) );
	$padre = reset( $e->get_tickets()->tickets );
	foreach ( $wpdb->get_col( $wpdb->prepare( 'SELECT event_id FROM ' . EM_EVENTS_TABLE . ' WHERE recurrence_set_id = %d', $r->recurrence_set_id ) ) as $lezione ) {
		$t = new EM_Ticket( array( 'event_id' => (int) $lezione, 'ticket_name' => 'Posto', 'ticket_spaces' => 20, 'ticket_price' => 0, 'ticket_status' => 1, 'ticket_parent' => $padre->ticket_id ) );
		if ( ! $t->save() ) {
			WP_CLI::error( "$nome $ora: posto della lezione $lezione non salvato" );
		}
	}
	$n     = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . EM_EVENTS_TABLE . ' WHERE recurrence_set_id = %d', $r->recurrence_set_id ) );
	$prima = $wpdb->get_var( $wpdb->prepare( 'SELECT event_id FROM ' . EM_EVENTS_TABLE . ' WHERE recurrence_set_id = %d ORDER BY event_start LIMIT 1', $r->recurrence_set_id ) );
	$posti = $prima ? em_get_event( $prima )->get_spaces() : 0;
	if ( ! $n || 20 !== $posti ) {
		WP_CLI::error( "$nome $ora: $n lezioni, posti sulla prima $posti" );
	}
	WP_CLI::log( "$nome $ora ($giorni): $n lezioni da $posti posti" );
}
WP_CLI::success( 'Prenotazioni pronte.' );
