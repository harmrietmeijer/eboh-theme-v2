<?php
require_once EBOH_THEME_DIR . '/inc/news-archive.php';

eboh_assert_same( '/wp-content/uploads/a.jpg', eboh_eerste_afbeelding( '<p>x</p><img class="y" src="/wp-content/uploads/a.jpg"><img src="/b.jpg">' ), 'kaart: eerste afbeelding uit de tekst' );
eboh_assert_same( 'https://x.test/f.png', eboh_eerste_afbeelding( "<img alt='' src='https://x.test/f.png'>" ), 'kaart: enkele aanhalingstekens' );
eboh_assert_same( '', eboh_eerste_afbeelding( '<img src="https://s.w.org/images/core/emoji/1f600.png" class="wp-smiley">' ), 'kaart: een smiley is geen foto' );
eboh_assert_same( '', eboh_eerste_afbeelding( '<p>alleen tekst</p>' ), 'kaart: zonder afbeelding leeg' );
