<?php
/**
 * Title: Mappa e distanza dalle palestre
 * Slug: mytime/mappa-distanza
 * Categories: mytime
 * Description: Mappa di OpenStreetMap con le palestre; il visitatore scrive il suo indirizzo e vede quanto dista da ognuna. Le posizioni delle palestre sono nell'attributo data-sedi (latitudine e longitudine).
 */
?>
<!-- wp:html -->
<div class="mt-mappa" data-sedi='[{"nome":"Camigliano","lat":43.8695,"lon":10.6059},{"nome":"Lunata","lat":43.8553,"lon":10.5716}]'>
	<form class="mt-mappa-form">
		<label for="mt-mappa-indirizzo">Il tuo indirizzo</label>
		<div class="mt-mappa-campo">
			<input id="mt-mappa-indirizzo" type="text" autocomplete="street-address" placeholder="Via, numero, comune" required>
			<button type="submit" class="wp-element-button">Calcola la distanza</button>
		</div>
	</form>
	<ul class="mt-mappa-risultati" aria-live="polite"></ul>
	<div class="mt-mappa-area"></div>
	<p class="mt-mappa-nota">Mappa e ricerca degli indirizzi sono di OpenStreetMap, che riceve il tuo indirizzo IP e l'indirizzo che cerchi (vedi la <a href="/privacy/">Privacy</a>).</p>
	<noscript><p>Per usare la mappa serve JavaScript. Gli indirizzi delle palestre sono in <a href="/sedi-e-orari/">Sedi e orari</a>.</p></noscript>
</div>
<!-- /wp:html -->
