<?php
require_once EBOH_THEME_DIR . '/tools/eboh-oud-nieuws-import/helpers.php';
require_once EBOH_THEME_DIR . '/inc/news-archive.php';

eboh_assert_same( true, eboh_oni_is_oud_bestand( 'https://www.eboh.nl/wp-content/uploads/2012/05/foto.JPG' ), 'import: bestand van de oude site' );
eboh_assert_same( false, eboh_oni_is_oud_bestand( 'https://eboh.nl.example.com/wp-content/uploads/a.jpg' ), 'import: andere host wordt niet opgehaald' );
eboh_assert_same( false, eboh_oni_is_oud_bestand( 'file:///etc/passwd' ), 'import: geen file-adressen' );
eboh_assert_same( false, eboh_oni_is_oud_bestand( 'https://eboh.nl/wp-content/uploads/x.php' ), 'import: geen php-bestanden' );
eboh_assert_same( 'https://eboh.nl/wp-content/uploads/foto.jpg', eboh_oni_origineel_url( 'https://eboh.nl/wp-content/uploads/foto-300x200.jpg?v=1' ), 'import: origineel van een verkleining' );

$html = '<a href="https://eboh.nl/wp-content/uploads/a.jpg"><img src="https://eboh.nl/wp-content/uploads/a-300x200.jpg" srcset="https://eboh.nl/wp-content/uploads/a-600x400.jpg 600w" sizes="100vw"></a> <a href="https://www.eboh.nl/ander-bericht/">x</a>';
eboh_assert_same(
	array( 'https://eboh.nl/wp-content/uploads/a.jpg', 'https://eboh.nl/wp-content/uploads/a-300x200.jpg' ),
	eboh_oni_bestanden_in_html( $html ),
	'import: vindt href en src'
);
eboh_assert_same(
	'<a href="/n/a.jpg"><img src="/n/a.jpg"></a> <a href="/ander-bericht/">x</a>',
	eboh_oni_herschrijf_html( $html, array( 'https://eboh.nl/wp-content/uploads/a.jpg' => '/n/a.jpg', 'https://eboh.nl/wp-content/uploads/a-300x200.jpg' => '/n/a.jpg' ) ),
	'import: herschrijft bestanden en interne links, zonder srcset'
);
eboh_assert_same(
	'<a href="https://eboh.nl/wp-content/uploads/mist.pdf">x</a>',
	eboh_oni_herschrijf_html( '<a href="https://eboh.nl/wp-content/uploads/mist.pdf">x</a>', array() ),
	'import: niet-opgehaald bestand houdt zijn volledige adres'
);

eboh_assert_same( 2015, eboh_archief_kies_jaar( '2015', array( 2026, 2015 ) ), 'archief: gevraagd jaar' );
eboh_assert_same( 2026, eboh_archief_kies_jaar( '1999', array( 2026, 2015 ) ), 'archief: onbekend jaar geeft het nieuwste' );
eboh_assert_same( 2026, eboh_archief_kies_jaar( array( 'x' ), array( 2026 ) ), 'archief: array in de URL geeft het nieuwste' );
eboh_assert_same( 0, eboh_archief_kies_jaar( 0, array() ), 'archief: zonder berichten 0' );

eboh_assert_same(
	'<p> tekst </p>',
	eboh_oni_verwijder_ontbrekend(
		'<p><a href="https://eboh.nl/wp-content/uploads/w.jpg"><img class="x" src="https://eboh.nl/wp-content/uploads/w-3x3.jpg" alt=""></a> tekst </p>',
		array( 'https://eboh.nl/wp-content/uploads/w.jpg', 'https://eboh.nl/wp-content/uploads/w-3x3.jpg' )
	),
	'import: ontbrekende afbeelding en link verdwijnen'
);
