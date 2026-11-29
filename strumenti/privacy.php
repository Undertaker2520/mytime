<?php
/**
 * Testo della pagina Privacy (bozza da far verificare). Solo in locale: wp eval-file strumenti/privacy.php
 * Su OVH il testo si copia dalla pagina locale (o si importa con i contenuti).
 */
if ( wp_get_environment_type() !== 'local' ) {
	WP_CLI::error( 'Solo in locale.' );
}

function mt_pv_h( $t ) {
	return "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">$t</h2>\n<!-- /wp:heading -->\n\n";
}
function mt_pv_p( $t ) {
	return "<!-- wp:paragraph -->\n<p>$t</p>\n<!-- /wp:paragraph -->\n\n";
}
function mt_pv_lista( array $voci ) {
	$li = '';
	foreach ( $voci as $v ) {
		$li .= "<!-- wp:list-item -->\n<li>$v</li>\n<!-- /wp:list-item -->\n";
	}
	return "<!-- wp:list -->\n<ul class=\"wp-block-list\">$li</ul>\n<!-- /wp:list -->\n\n";
}

$email = '<a href="mailto:mytime.asd@libero.it">mytime.asd@libero.it</a>';
$testo =
	mt_pv_p( '<strong>Bozza da far verificare.</strong> [DA COMPLETARE: far rileggere l\'informativa prima della pubblicazione]' )
	. mt_pv_h( 'Chi tratta i dati' )
	. mt_pv_p( "ASD MyTime, associazione sportiva dilettantistica di Capannori (LU). [DA COMPLETARE: codice fiscale e sede legale]. Email: $email" )

	. mt_pv_h( 'Se visiti il sito' )
	. mt_pv_p( 'Chi visita il sito non riceve cookie e non viene tracciato: niente statistiche, niente pubblicità, niente contenuti di social network. Per questo non c\'è il banner dei cookie.' )
	. mt_pv_p( 'Come ogni sito, il server del fornitore di hosting registra per motivi di sicurezza alcuni dati tecnici delle visite, come l\'indirizzo IP e la pagina richiesta. [DA COMPLETARE: fornitore di hosting (OVH) e tempi di conservazione dei log]' )

	. mt_pv_h( 'Se prenoti una lezione' )
	. mt_pv_p( 'Per prenotare ci servono:' )
	. mt_pv_lista(
		array(
			'nome, email e telefono, per sapere chi viene e poterti avvisare se una lezione cambia;',
			'la lezione che prenoti e quando, per tenere il conto dei posti;',
			'il commento, se lo scrivi (per esempio il nome di tuo figlio o tua figlia, se prenoti per lui o per lei).',
		)
	)
	. mt_pv_p( 'La prima volta che prenoti si crea un account con il tuo nome utente e la tua email: ti serve per vedere e disdire le prenotazioni. La password la scegli tu e noi non la vediamo.' )
	. mt_pv_p( 'Usiamo questi dati solo per gestire le prenotazioni e i corsi (articolo 6.1.b del GDPR: servono per darti il servizio che chiedi). Non li usiamo per pubblicità e non li diamo ad altri. Li vedono i soci dell\'associazione che gestiscono i corsi e il fornitore di hosting che ospita il sito. Le email di conferma partono dal server del sito.' )
	. mt_pv_p( 'Per i minorenni prenota un genitore, con il proprio nome e la propria email: nel modulo c\'è una casella per dichiararlo.' )
	. mt_pv_p( 'Teniamo le prenotazioni fino alla fine dell\'anno sportivo e poi le cancelliamo [DA COMPLETARE: per quanto tempo dopo il 30 aprile]. L\'account resta finché non ci chiedi di cancellarlo.' )

	. mt_pv_h( 'Cookie' )
	. mt_pv_p( 'Solo se accedi al tuo account il sito usa i cookie tecnici di WordPress che servono a tenerti collegato (<code>wordpress_logged_in_…</code>, <code>wordpress_sec_…</code>, <code>wordpress_test_cookie</code>). Si cancellano quando esci o dopo qualche giorno. Non servono a profilarti e non richiedono il consenso.' )

	. mt_pv_h( 'Se ci contatti' )
	. mt_pv_p( 'Se ci chiami, ci scrivi su WhatsApp o per email, usiamo i tuoi dati solo per risponderti e per gestire l\'iscrizione ai corsi.' )

	. mt_pv_h( 'Mappa delle palestre' )
	. mt_pv_p( 'La mappa delle pagine Corsi, Sedi e orari e Contatti è sempre visibile: quando apri una di queste pagine il tuo browser scarica le immagini della mappa da OpenStreetMap e, se cerchi un indirizzo, invia l\'indirizzo che scrivi al servizio di ricerca Nominatim di OpenStreetMap, insieme al tuo indirizzo IP. Noi non riceviamo né salviamo l\'indirizzo. Il servizio è gestito dalla OpenStreetMap Foundation (<a href="https://osmfoundation.org/wiki/Privacy_Policy">informativa di OpenStreetMap</a>). [DA COMPLETARE: far verificare questo paragrafo]' )

	. mt_pv_h( 'I tuoi diritti' )
	. mt_pv_p( "Puoi chiederci in ogni momento di vedere, correggere o cancellare i tuoi dati, cancellare l'account o averne una copia, scrivendo a $email. Rispondiamo entro un mese. Puoi anche presentare reclamo al <a href=\"https://www.garanteprivacy.it\">Garante per la protezione dei dati personali</a>." );

$p = get_page_by_path( 'privacy' );
if ( ! $p ) {
	WP_CLI::error( 'Pagina Privacy non trovata.' );
}
$id = wp_update_post( wp_slash( array( 'ID' => $p->ID, 'post_content' => $testo ) ), true );
if ( is_wp_error( $id ) ) {
	WP_CLI::error( $id->get_error_message() );
}
WP_CLI::success( "Privacy aggiornata ($id)" );
