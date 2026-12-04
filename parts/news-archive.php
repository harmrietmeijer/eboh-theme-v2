<?php
/**
 * Nieuwsarchief: berichten per jaar, met categorie en zoeken (?archief=1).
 * Gebruikt door index.php (berichtenpagina) en template-nieuws.php.
 *
 * @package EBOH
 */

$pagina_id  = (int) get_queried_object_id();
$pagina_url = $pagina_id ? get_permalink( $pagina_id ) : home_url( '/nieuws/' );

$active_cat = isset( $_GET['cat_slug'] ) && is_string( $_GET['cat_slug'] ) ? sanitize_key( wp_unslash( $_GET['cat_slug'] ) ) : '';
$zoek       = isset( $_GET['zoek'] ) && is_string( $_GET['zoek'] ) ? sanitize_text_field( wp_unslash( $_GET['zoek'] ) ) : '';
$jaren      = eboh_archief_jaren();
$jaar       = eboh_archief_kies_jaar( isset( $_GET['jaar'] ) ? $_GET['jaar'] : 0, $jaren );
$basis      = add_query_arg( array( 'archief' => 1, 'jaar' => $jaar ), $pagina_url );
$paged      = max( 1, (int) get_query_var( 'paged' ) );

$args = array(
	'post_type'           => 'post',
	'posts_per_page'      => 12,
	'paged'               => $paged,
	'orderby'             => 'date',
	'order'               => 'DESC',
	'ignore_sticky_posts' => true,
);
if ( $jaar ) {
	$args['year'] = $jaar;
}
if ( '' !== $active_cat ) {
	$args['category_name'] = $active_cat;
}
if ( '' !== $zoek ) {
	$args['s'] = $zoek;
}
$archief_query = new WP_Query( $args );
?>
<div class="news-switch">
	<h2 class="news-switch__title"><?php esc_html_e( 'Nieuwsarchief', 'eboh-v2' ); ?></h2>
	<a class="news-switch__link" href="<?php echo esc_url( $pagina_url ); ?>">&larr; <?php esc_html_e( 'Actueel nieuws', 'eboh-v2' ); ?></a>
</div>

<nav class="news-years" aria-label="<?php esc_attr_e( 'Kies een jaar', 'eboh-v2' ); ?>">
	<?php foreach ( $jaren as $j ) : ?>
		<a class="news-years__item<?php echo $j === $jaar ? ' is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( array( 'archief' => 1, 'jaar' => $j ), $pagina_url ) ); ?>"><?php echo (int) $j; ?></a>
	<?php endforeach; ?>
</nav>

<form class="news-search" method="get" action="<?php echo esc_url( $pagina_url ); ?>">
	<?php if ( ! get_option( 'permalink_structure' ) ) : ?>
		<input type="hidden" name="page_id" value="<?php echo (int) $pagina_id; ?>">
	<?php endif; ?>
	<input type="hidden" name="archief" value="1">
	<input type="hidden" name="jaar" value="<?php echo (int) $jaar; ?>">
	<?php if ( '' !== $active_cat ) : ?><input type="hidden" name="cat_slug" value="<?php echo esc_attr( $active_cat ); ?>"><?php endif; ?>
	<label class="screen-reader-text" for="news-zoek"><?php esc_html_e( 'Zoek in dit jaar', 'eboh-v2' ); ?></label>
	<input class="news-search__input" id="news-zoek" type="search" name="zoek" value="<?php echo esc_attr( $zoek ); ?>" placeholder="<?php echo esc_attr( sprintf( __( 'Zoek in %d', 'eboh-v2' ), $jaar ) ); ?>">
	<button class="btn" type="submit"><?php esc_html_e( 'Zoeken', 'eboh-v2' ); ?></button>
</form>

<nav class="news-filters" aria-label="<?php esc_attr_e( 'Filter op categorie', 'eboh-v2' ); ?>">
	<a class="news-filters__item<?php echo '' === $active_cat ? ' is-active' : ''; ?>" href="<?php echo esc_url( $basis ); ?>"><?php esc_html_e( 'Alle', 'eboh-v2' ); ?></a>
	<?php foreach ( get_categories( array( 'hide_empty' => true ) ) as $cat ) : ?>
		<a class="news-filters__item<?php echo $active_cat === $cat->slug ? ' is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'cat_slug', $cat->slug, $basis ) ); ?>"><?php echo esc_html( $cat->name ); ?></a>
	<?php endforeach; ?>
</nav>

<?php if ( $archief_query->have_posts() ) : ?>
	<div class="news-grid">
		<?php while ( $archief_query->have_posts() ) : $archief_query->the_post(); ?>
			<?php get_template_part( 'parts/news-card' ); ?>
		<?php endwhile; ?>
	</div>
	<div class="news-pagination">
		<?php
		echo wp_kses_post( (string) paginate_links( array(
			'total'     => $archief_query->max_num_pages,
			'current'   => $paged,
			'prev_text' => '&larr; ' . esc_html__( 'Vorige', 'eboh-v2' ),
			'next_text' => esc_html__( 'Volgende', 'eboh-v2' ) . ' &rarr;',
		) ) );
		wp_reset_postdata();
		?>
	</div>
<?php else : ?>
	<p style="margin-top:32px;"><?php esc_html_e( 'Geen nieuwsberichten gevonden.', 'eboh-v2' ); ?></p>
<?php endif; ?>
