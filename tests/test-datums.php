<?php
// get_the_date() geeft een vertaalde tekst ('12 mei 2026'). strtotime() begrijpt
// dat niet, waarna date_i18n() de datum van vandaag toont. Gebruik
// get_the_date( 'formaat' ) rechtstreeks.
$fout = array();
foreach ( array_merge( glob( EBOH_THEME_DIR . '/*.php' ), glob( EBOH_THEME_DIR . '/{inc,parts}/*.php', GLOB_BRACE ) ) as $bestand ) {
	if ( preg_match( '/strtotime\(\s*get_the_(date|modified_date)\(/', file_get_contents( $bestand ) ) ) {
		$fout[] = basename( $bestand );
	}
}
eboh_assert_same( '', implode( ', ', $fout ), 'datums: geen strtotime() op een vertaalde berichtdatum' );
