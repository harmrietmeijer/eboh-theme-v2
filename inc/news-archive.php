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
