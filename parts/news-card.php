<?php
/**
 * News Card Template Part
 * Stacked layout: foto bovenop, tekst eronder. Hard edges, gelijke hoogte
 * dankzij flex-column met content-area die uitrekt.
 *
 * @package EBOH
 * @since 2.0.0
 */

$categories = get_the_category();
// Uitgelichte afbeelding, anders de eerste foto uit de tekst, anders een
// rustig vlak met het clublogo (niet steeds dezelfde voetbalfoto).
$thumb_url = get_the_post_thumbnail_url( get_the_ID(), 'large' )
    ?: eboh_eerste_afbeelding( get_post_field( 'post_content', get_the_ID() ) );
$leeg      = ! $thumb_url;
if ( $leeg ) {
    $thumb_url = get_template_directory_uri() . '/assets/images/logo-eboh.png';
}
?>

<a href="<?php the_permalink(); ?>" class="news-card fade-in-up">
    <div class="news-card__media<?php echo $leeg ? ' news-card__media--leeg' : eboh_beeld_class(); ?>" style="background-image: url('<?php echo esc_url( $thumb_url ); ?>');"
         role="img"
         aria-label="<?php echo esc_attr( get_the_title() ); ?>"></div>
    <div class="news-card__body">
        <div class="news-card__meta">
            <span class="news-card__tag">
                <?php
                if ( ! empty( $categories ) ) {
                    echo esc_html( $categories[0]->name );
                } else {
                    esc_html_e( 'Nieuws', 'eboh' );
                }
                ?>
            </span>
            <span class="news-card__date"><?php echo esc_html( get_the_date( 'd M Y' ) ); ?></span>
        </div>
        <h3 class="news-card__title"><?php the_title(); ?></h3>
        <p class="news-card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 20 ) ); ?></p>
    </div>
</a>
