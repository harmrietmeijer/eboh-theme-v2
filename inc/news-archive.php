<?php
/**
 * Nieuwsarchief: de weergave "per jaar" op de nieuwspagina.
 *
 * @package EBOH
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Welk jaar tonen? Het gevraagde als daar berichten van zijn, anders het
 * nieuwste. 0 als er geen berichten zijn.
 *
 * @param mixed $gevraagd Waarde uit de URL.
 * @param int[] $jaren    Beschikbare jaren, nieuwste eerst.
 */
function eboh_archief_kies_jaar( $gevraagd, array $jaren ) {
	$gevraagd = is_scalar( $gevraagd ) ? (int) $gevraagd : 0;
	if ( in_array( $gevraagd, $jaren, true ) ) {
		return $gevraagd;
	}
	return $jaren ? $jaren[0] : 0;
}

/** @return int[] Jaren met gepubliceerde berichten, nieuwste eerst. */
function eboh_archief_jaren() {
	global $wpdb;
	$jaren = $wpdb->get_col( "SELECT DISTINCT YEAR(post_date) FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status = 'publish' ORDER BY 1 DESC" );
	return array_map( 'intval', $jaren );
}

/**
 * Eerste echte afbeelding in een berichttekst ('' als er geen is). Oude
 * berichten hebben vaak geen uitgelichte afbeelding.
 */
function eboh_eerste_afbeelding( $html ) {
	if ( ! preg_match_all( '/<img\b[^>]*?\bsrc\s*=\s*(["\'])(.*?)\1/i', (string) $html, $m ) ) {
		return '';
	}
	foreach ( $m[2] as $src ) {
		if ( false === stripos( $src, 'emoji' ) && false === stripos( $src, 'smilies' ) ) {
			return $src;
		}
	}
	return '';
}

/**
 * Moet een afbeelding in zijn geheel getoond worden? Brede banners (met tekst
 * erop) en staande posters verliezen te veel als ze het vak vullen.
 */
function eboh_beeld_passend( $breedte, $hoogte ) {
	if ( $breedte <= 0 || $hoogte <= 0 ) {
		return false;
	}
	$verhouding = $breedte / $hoogte;
	return $verhouding >= 2 || $verhouding <= 1;
}

/** Class voor het vak van de uitgelichte afbeelding van het huidige bericht. */
function eboh_beeld_class() {
	$beeld = wp_get_attachment_image_src( get_post_thumbnail_id(), 'large' );
	return $beeld && eboh_beeld_passend( $beeld[1], $beeld[2] ) ? ' beeld-passend' : '';
}
