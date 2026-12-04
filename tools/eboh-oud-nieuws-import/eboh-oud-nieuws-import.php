<?php
/**
 * Plugin Name: EBOH Oud nieuws importeren
 * Description: Eenmalig: haalt de nieuwsberichten van de oude site (eboh.nl) op via de openbare WordPress-API, met afbeeldingen. Verwijder de plugin na afloop.
 * Version: 1.0.0
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/helpers.php';

if ( ! defined( 'EBOH_ONI_BRON' ) ) {
	define( 'EBOH_ONI_BRON', 'https://eboh.nl' );
}
define( 'EBOH_ONI_MAX_PIXELS', 1600 );
define( 'EBOH_ONI_MIN_VRIJ', 500 * 1024 * 1024 );

add_action( 'admin_menu', function () {
	add_management_page( 'Oud nieuws importeren', 'Oud nieuws importeren', 'manage_options', 'eboh-oud-nieuws', 'eboh_oni_pagina' );
} );
add_action( 'wp_ajax_eboh_oni_stap', 'eboh_oni_ajax_stap' );

/** Staat deze site zelf al op het oude adres? Dan haalt hij van zichzelf op. */
function eboh_oni_is_zelfde_site() {
	return eboh_oni_is_oude_url( home_url( '/' ) );
}

function eboh_oni_sleutel( $jaar ) {
	return 'eboh_oni_pos_' . ( $jaar ? (int) $jaar : 'alles' );
}

function eboh_oni_pagina() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1>Oud nieuws importeren</h1>
		<?php if ( eboh_oni_is_zelfde_site() ) : ?>
			<div class="notice notice-error"><p>Deze site staat zelf op eboh.nl. Importeren kan alleen vóór de livegang.</p></div></div>
			<?php return; ?>
		<?php endif; ?>
		<p>Haalt de berichten van <code><?php echo esc_html( EBOH_ONI_BRON ); ?></code> op, oudste eerst. Laat dit tabblad open. Stoppen en later verdergaan kan altijd; berichten worden niet dubbel geïmporteerd.</p>
		<p>
			<label>Alleen het jaar <input type="number" id="oni-jaar" min="2010" max="<?php echo (int) gmdate( 'Y' ); ?>" placeholder="alles"></label>
			<label><input type="checkbox" id="oni-opnieuw"> vanaf het begin nalopen (nieuwe berichten en mislukte afbeeldingen)</label>
		</p>
		<p>
			<button class="button button-primary" id="oni-start">Start</button>
			<button class="button" id="oni-stop" disabled>Stop</button>
		</p>
		<p id="oni-stand" style="font-size:15px"></p>
		<pre id="oni-log" style="max-height:360px;overflow:auto;background:#fff;border:1px solid #ccd0d4;padding:10px"></pre>
	</div>
	<script>
	(function () {
		var nonce = <?php echo wp_json_encode( wp_create_nonce( 'eboh_oni' ) ); ?>;
		var start = document.getElementById('oni-start'), stop = document.getElementById('oni-stop');
		var stand = document.getElementById('oni-stand'), log = document.getElementById('oni-log');
		var bezig = false, fouten = 0;

		function regel(t) { log.textContent += t + '\n'; log.scrollTop = log.scrollHeight; }
		function klaar() { bezig = false; start.disabled = false; stop.disabled = true; }

		function stap(opnieuw) {
			if (!bezig) { klaar(); regel('Gestopt.'); return; }
			var data = new FormData();
			data.append('action', 'eboh_oni_stap');
			data.append('nonce', nonce);
			data.append('jaar', document.getElementById('oni-jaar').value);
			if (opnieuw) { data.append('opnieuw', '1'); }
			fetch(ajaxurl, { method: 'POST', body: data, credentials: 'same-origin' })
				.then(function (r) { return r.json(); })
				.then(function (r) {
					if (!r.success) { throw new Error(r.data || 'onbekende fout'); }
					fouten = 0;
					r.data.regels.forEach(regel);
					stand.textContent = r.data.positie + ' van ' + r.data.totaal + ' berichten verwerkt';
					if (r.data.klaar) { klaar(); regel('Klaar.'); return; }
					setTimeout(function () { stap(false); }, 1000);
				})
				.catch(function (e) {
					// Niet eindeloos herhalen: na twee fouten op rij stoppen.
					fouten += 1;
					regel('Fout: ' + e.message);
					if (fouten >= 2) { klaar(); regel('Twee fouten op rij: gestopt. Probeer later opnieuw met Start.'); return; }
					setTimeout(function () { stap(false); }, 15000);
				});
		}

		start.addEventListener('click', function () {
			bezig = true; fouten = 0; start.disabled = true; stop.disabled = false;
			stap(document.getElementById('oni-opnieuw').checked);
		});
		stop.addEventListener('click', function () { bezig = false; });
	}());
	</script>
	<?php
}

/** Eén stap: zoveel berichten als in ongeveer 15 seconden passen. */
function eboh_oni_ajax_stap() {
	if ( ! current_user_can( 'manage_options' ) || ! check_ajax_referer( 'eboh_oni', 'nonce', false ) ) {
		wp_send_json_error( 'geen toegang (herlaad de pagina)' );
	}
	if ( eboh_oni_is_zelfde_site() ) {
		wp_send_json_error( 'deze site staat zelf op eboh.nl' );
	}
	$vrij = function_exists( 'disk_free_space' ) ? @disk_free_space( wp_upload_dir()['basedir'] ) : false;
	if ( false !== $vrij && $vrij < EBOH_ONI_MIN_VRIJ ) {
		wp_send_json_error( 'minder dan 500 MB schijfruimte vrij' );
	}
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 300 );
	}

	$jaar    = isset( $_POST['jaar'] ) ? absint( $_POST['jaar'] ) : 0;
	$sleutel = eboh_oni_sleutel( $jaar );
	if ( ! empty( $_POST['opnieuw'] ) ) {
		delete_option( $sleutel );
	}
	$positie = (int) get_option( $sleutel, 0 );

	$args = array(
		'per_page' => 5,
		'offset'   => $positie,
		'orderby'  => 'date',
		'order'    => 'asc',
		'_embed'   => 1,
	);
	if ( $jaar ) {
		$args['after']  = ( $jaar - 1 ) . '-12-31T23:59:59';
		$args['before'] = ( $jaar + 1 ) . '-01-01T00:00:00';
	}
	$antwoord = wp_remote_get( add_query_arg( $args, EBOH_ONI_BRON . '/wp-json/wp/v2/posts' ), array( 'timeout' => 30 ) );
	if ( is_wp_error( $antwoord ) ) {
		wp_send_json_error( 'oude site niet bereikbaar: ' . $antwoord->get_error_message() );
	}
	$berichten = json_decode( wp_remote_retrieve_body( $antwoord ), true );
	if ( 200 !== wp_remote_retrieve_response_code( $antwoord ) || ! is_array( $berichten ) ) {
		wp_send_json_error( 'oude site gaf HTTP ' . wp_remote_retrieve_response_code( $antwoord ) );
	}
	$totaal = (int) wp_remote_retrieve_header( $antwoord, 'x-wp-total' );

	$regels = array();
	$begin  = time();
	foreach ( $berichten as $bericht ) {
		$regels[] = eboh_oni_importeer( $bericht );
		++$positie;
		update_option( $sleutel, $positie, false );
		if ( time() - $begin >= 15 ) {
			break;
		}
	}

	wp_send_json_success( array(
		'regels'  => $regels,
		'positie' => $positie,
		'totaal'  => $totaal,
		'klaar'   => empty( $berichten ) || $positie >= $totaal,
	) );
}

function eboh_oni_zoek( $meta, $waarde, $type ) {
	$gevonden = get_posts( array(
		'post_type'        => $type,
		'post_status'      => 'any',
		'meta_key'         => $meta,
		'meta_value'       => $waarde,
		'numberposts'      => 1,
		'fields'           => 'ids',
		'suppress_filters' => true,
	) );
	return $gevonden ? (int) $gevonden[0] : 0;
}

/** Importeer (of herstel) één bericht. Geeft een logregel terug. */
function eboh_oni_importeer( array $bericht ) {
	$oud_id = isset( $bericht['id'] ) ? (int) $bericht['id'] : 0;
	$titel  = html_entity_decode( (string) ( $bericht['title']['rendered'] ?? '' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$label  = substr( (string) ( $bericht['date'] ?? '' ), 0, 10 ) . '  ' . $titel;

	$bestaat = eboh_oni_zoek( '_eboh_oud_id', $oud_id, 'post' );
	if ( $bestaat && ! get_post_meta( $bestaat, '_eboh_oud_mist', true ) ) {
		return $label . ' — stond er al';
	}

	$categorieen = array();
	foreach ( (array) ( $bericht['_embedded']['wp:term'] ?? array() ) as $groep ) {
		foreach ( (array) $groep as $term ) {
			if ( 'category' !== ( $term['taxonomy'] ?? '' ) ) {
				continue;
			}
			$naam     = html_entity_decode( (string) $term['name'], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			$bestaand = get_term_by( 'slug', sanitize_title( $term['slug'] ), 'category' );
			if ( $bestaand ) {
				$categorieen[] = (int) $bestaand->term_id;
				continue;
			}
			$nieuw = wp_insert_term( $naam, 'category', array( 'slug' => sanitize_title( $term['slug'] ) ) );
			if ( ! is_wp_error( $nieuw ) ) {
				$categorieen[] = (int) $nieuw['term_id'];
			}
		}
	}

	$data = array(
		'post_type'     => 'post',
		'post_status'   => 'publish',
		'post_title'    => $titel,
		'post_name'     => sanitize_title( (string) ( $bericht['slug'] ?? '' ) ),
		'post_date'     => str_replace( 'T', ' ', (string) ( $bericht['date'] ?? '' ) ),
		'post_date_gmt' => str_replace( 'T', ' ', (string) ( $bericht['date_gmt'] ?? '' ) ),
		'post_content'  => '',
		'post_category' => $categorieen,
	);
	if ( $bestaat ) {
		$id = $bestaat;
	} else {
		$id = wp_insert_post( wp_slash( $data ), true );
		if ( is_wp_error( $id ) ) {
			return $label . ' — MISLUKT: ' . $id->get_error_message();
		}
		update_post_meta( $id, '_eboh_oud_id', $oud_id );
	}
	// Tot alles binnen is: gemarkeerd, zodat een afgebroken stap wordt hersteld.
	update_post_meta( $id, '_eboh_oud_mist', 1 );

	$html    = (string) ( $bericht['content']['rendered'] ?? '' );
	$vervang = array();
	$mist    = 0;
	$weg     = array(); // Staat niet (meer) op de oude site: niet opnieuw proberen.
	foreach ( eboh_oni_bestanden_in_html( $html ) as $url ) {
		$bijlage = eboh_oni_haal_bestand( $url, $id );
		if ( $bijlage > 0 ) {
			$vervang[ $url ] = wp_make_link_relative( wp_get_attachment_url( $bijlage ) );
		} elseif ( -1 === $bijlage ) {
			$weg[] = $url;
		} else {
			++$mist;
		}
	}

	$uitgelicht = (string) ( $bericht['_embedded']['wp:featuredmedia'][0]['source_url'] ?? '' );
	if ( $uitgelicht && eboh_oni_is_oud_bestand( $uitgelicht ) ) {
		$bijlage = eboh_oni_haal_bestand( $uitgelicht, $id );
		if ( $bijlage > 0 ) {
			set_post_thumbnail( $id, $bijlage );
		} elseif ( -1 === $bijlage ) {
			$weg[] = $uitgelicht;
		} else {
			++$mist;
		}
	}

	// De tekst komt van buiten: filteren, maar video's (iframe) behouden.
	$toegestaan           = wp_kses_allowed_html( 'post' );
	$toegestaan['iframe'] = array(
		'src' => true, 'width' => true, 'height' => true, 'title' => true,
		'frameborder' => true, 'allow' => true, 'allowfullscreen' => true, 'loading' => true,
	);
	$inhoud = wp_kses( eboh_oni_herschrijf_html( eboh_oni_verwijder_ontbrekend( $html, $weg ), $vervang ), $toegestaan );
	wp_update_post( wp_slash( array(
		'ID'            => $id,
		'post_content'  => $inhoud,
		'post_date'     => $data['post_date'],
		'post_date_gmt' => $data['post_date_gmt'],
	) ) );

	if ( $weg ) {
		update_post_meta( $id, '_eboh_oud_ontbreekt', array_values( array_unique( $weg ) ) );
	}
	$ontbreekt = $weg ? ', ' . count( array_unique( $weg ) ) . ' bestand(en) ontbreken op de oude site' : '';
	if ( $mist ) {
		return $label . ' — geïmporteerd, ' . $mist . ' bestand(en) niet opgehaald (' . ( $GLOBALS['eboh_oni_laatste_fout'] ?? '?' ) . ')' . $ontbreekt;
	}
	delete_post_meta( $id, '_eboh_oud_mist' );
	return $label . ' — ok' . $ontbreekt;
}

/**
 * Haal een bestand van de oude site in de mediabibliotheek (één keer per
 * origineel). Grote afbeeldingen worden verkleind tot EBOH_ONI_MAX_PIXELS.
 *
 * @return int Bijlage-ID, -1 als de oude site het niet heeft (404), 0 als het
 *             nu niet lukte (later opnieuw).
 */
function eboh_oni_haal_bestand( $url, $post_id ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$origineel = eboh_oni_origineel_url( $url );
	$bestaat   = eboh_oni_zoek( '_eboh_oud_url', $origineel, 'attachment' );
	if ( $bestaat ) {
		return $bestaat;
	}

	// Rustig aan: veel verzoeken achter elkaar kan de server blokkeren.
	usleep( 200000 );

	// Eerst het origineel; bestaat dat niet, dan het adres uit de tekst.
	$tmp  = download_url( $origineel, 60 );
	$bron = $origineel;
	if ( is_wp_error( $tmp ) && $origineel !== $url ) {
		$tmp  = download_url( $url, 60 );
		$bron = $url;
	}
	if ( is_wp_error( $tmp ) ) {
		if ( 'http_404' === $tmp->get_error_code() ) {
			return -1;
		}
		$GLOBALS['eboh_oni_laatste_fout'] = 'download: ' . $tmp->get_error_message();
		return 0;
	}

	$naam = sanitize_file_name( rawurldecode( basename( (string) parse_url( $bron, PHP_URL_PATH ) ) ) );
	if ( preg_match( '/\.(jpe?g|png|webp)$/i', $naam ) ) {
		$maat = @getimagesize( $tmp );
		if ( $maat && max( $maat[0], $maat[1] ) > EBOH_ONI_MAX_PIXELS ) {
			$editor = wp_get_image_editor( $tmp );
			if ( ! is_wp_error( $editor ) && ! is_wp_error( $editor->resize( EBOH_ONI_MAX_PIXELS, EBOH_ONI_MAX_PIXELS ) ) ) {
				// Een eigen naam mét extensie: anders kan save() op $tmp zelf
				// uitkomen en wist de unlink hieronder het resultaat.
				$klein = $editor->save( $tmp . '-klein.' . strtolower( pathinfo( $naam, PATHINFO_EXTENSION ) ), $maat['mime'] );
				if ( ! is_wp_error( $klein ) ) {
					if ( $klein['path'] !== $tmp ) {
						@unlink( $tmp );
					}
					$tmp = $klein['path'];
				}
			}
		}
	}

	// Bespaar schijfruimte: alleen de maten die het thema echt toont.
	$alleen = function ( $maten ) {
		return array_intersect_key( $maten, array_flip( array( 'thumbnail', 'medium', 'large' ) ) );
	};
	add_filter( 'intermediate_image_sizes_advanced', $alleen );
	$id = media_handle_sideload( array( 'name' => $naam, 'tmp_name' => $tmp ), $post_id );
	remove_filter( 'intermediate_image_sizes_advanced', $alleen );

	if ( is_wp_error( $id ) ) {
		@unlink( $tmp );
		$GLOBALS['eboh_oni_laatste_fout'] = 'opslaan: ' . $id->get_error_message();
		return 0;
	}
	update_post_meta( $id, '_eboh_oud_url', $origineel );
	return (int) $id;
}
