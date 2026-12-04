<?php
/**
 * Pure hulpfuncties voor de import van oud nieuws. Geen WordPress nodig,
 * zodat tests/test-oud-nieuws.php ze kan draaien.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Alleen de oude site is een toegestane bron van pagina's en bestanden. */
function eboh_oni_is_oude_url( $url ) {
	$delen = parse_url( (string) $url );
	if ( ! $delen || empty( $delen['host'] ) || empty( $delen['scheme'] ) ) {
		return false;
	}
	return in_array( strtolower( $delen['scheme'] ), array( 'http', 'https' ), true )
		&& in_array( strtolower( $delen['host'] ), array( 'eboh.nl', 'www.eboh.nl' ), true );
}

/** Is dit een bestand uit de mediamap van de oude site dat we meenemen? */
function eboh_oni_is_oud_bestand( $url ) {
	if ( ! eboh_oni_is_oude_url( $url ) ) {
		return false;
	}
	$pad = (string) parse_url( (string) $url, PHP_URL_PATH );
	return false !== strpos( $pad, '/wp-content/uploads/' )
		&& false === strpos( $pad, '..' )
		&& 1 === preg_match( '/\.(jpe?g|png|gif|webp|bmp|pdf|docx?|xlsx?)$/i', $pad );
}

/** 'foto-300x200.jpg' -> 'foto.jpg' (het origineel van een WordPress-verkleining). */
function eboh_oni_origineel_url( $url ) {
	$url = preg_replace( '/[?#].*$/', '', (string) $url );
	return preg_replace( '/-\d{2,5}x\d{2,5}(?=\.(jpe?g|png|gif|webp|bmp)$)/i', '', $url );
}

/**
 * Alle mediabestanden waar de tekst naar verwijst (src en href).
 *
 * @return string[] Unieke URL's zoals ze letterlijk in de tekst staan.
 */
function eboh_oni_bestanden_in_html( $html ) {
	if ( ! preg_match_all( '/\b(?:src|href)\s*=\s*(["\'])(.*?)\1/i', (string) $html, $m ) ) {
		return array();
	}
	return array_values( array_unique( array_filter( $m[2], 'eboh_oni_is_oud_bestand' ) ) );
}

/**
 * Vervang bestandsadressen door de nieuwe, haal srcset/sizes weg (die wijzen
 * naar de oude site) en maak links tussen oude berichten relatief.
 *
 * @param string $html
 * @param array  $vervang oud adres => nieuw (relatief) adres.
 */
function eboh_oni_herschrijf_html( $html, array $vervang ) {
	$html = preg_replace( '/\s(?:srcset|sizes)\s*=\s*(["\']).*?\1/i', '', (string) $html );

	// Langste eerst, zodat een adres dat het begin van een ander is niet botst.
	uksort( $vervang, function ( $a, $b ) {
		return strlen( $b ) - strlen( $a );
	} );
	$html = strtr( $html, $vervang );

	// <a href="https://eboh.nl/ander-bericht/"> -> /ander-bericht/. Bestanden die
	// niet gedownload konden worden (wp-content) houden hun volledige adres.
	return preg_replace(
		'#\bhref=(["\'])https?://(?:www\.)?eboh\.nl(?=/)(?!/wp-)#i',
		'href=$1',
		$html
	);
}

/**
 * Haal verwijzingen weg naar bestanden die op de oude site niet (meer)
 * bestaan: de <img> verdwijnt, bij een <a> blijft alleen de inhoud over.
 *
 * @param string   $html
 * @param string[] $urls
 */
function eboh_oni_verwijder_ontbrekend( $html, array $urls ) {
	foreach ( $urls as $url ) {
		$u    = preg_quote( $url, '~' );
		$html = preg_replace( '~<img\b[^>]*\bsrc=(["\'])' . $u . '\1[^>]*>~i', '', (string) $html );
		$html = preg_replace( '~<a\b[^>]*\bhref=(["\'])' . $u . '\1[^>]*>(.*?)</a>~is', '$2', $html );
	}
	return (string) $html;
}
