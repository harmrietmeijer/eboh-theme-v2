<?php
/**
 * Template Name: Nieuws
 * Template Post Type: page
 *
 * @package EBOH
 * @since 2.0.0
 */

get_header();
$hero_image = get_the_post_thumbnail_url( get_the_ID(), 'full' );
?>

<section class="page-hero<?php echo $hero_image ? ' page-hero--image' : ''; ?>"
	<?php if ( $hero_image ) : ?>style="background-image: url('<?php echo esc_url( $hero_image ); ?>');"<?php endif; ?>>
	<div class="page-hero__container">
		<p class="page-hero__breadcrumbs"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a> / <?php the_title(); ?></p>
		<span class="page-hero__eyebrow"><?php esc_html_e( 'Van de club', 'eboh' ); ?></span>
		<h1 class="page-hero__title"><?php the_title(); ?></h1>
		<?php if ( get_the_excerpt() ) : ?>
			<p class="page-hero__subtitle"><?php echo esc_html( get_the_excerpt() ); ?></p>
		<?php endif; ?>
	</div>
</section>

<main id="main" class="page-shell page-shell--muted">
	<div class="page-container">

		<?php
		// Weergave: actueel nieuws, of het archief per jaar (?archief=1).
		$archief    = isset( $_GET['archief'] );
		$cats       = get_categories( array( 'hide_empty' => true ) );
		$active_cat = isset( $_GET['cat_slug'] ) ? sanitize_key( $_GET['cat_slug'] ) : '';
		$zoek       = ( $archief && isset( $_GET['zoek'] ) && is_string( $_GET['zoek'] ) ) ? sanitize_text_field( wp_unslash( $_GET['zoek'] ) ) : '';
		$jaren      = $archief ? eboh_archief_jaren() : array();
		$jaar       = $archief ? eboh_archief_kies_jaar( isset( $_GET['jaar'] ) ? $_GET['jaar'] : 0, $jaren ) : 0;
		$basis      = get_permalink();
		if ( $archief ) {
			$basis = add_query_arg( array( 'archief' => 1, 'jaar' => $jaar ), $basis );
		}
		?>
		<div class="news-switch">
			<?php if ( $archief ) : ?>
				<h2 class="news-switch__title"><?php esc_html_e( 'Nieuwsarchief', 'eboh-v2' ); ?></h2>
				<a class="news-switch__link" href="<?php echo esc_url( get_permalink() ); ?>">&larr; <?php esc_html_e( 'Actueel nieuws', 'eboh-v2' ); ?></a>
			<?php else : ?>
				<a class="news-switch__link" href="<?php echo esc_url( add_query_arg( 'archief', 1, get_permalink() ) ); ?>"><?php esc_html_e( 'Nieuwsarchief', 'eboh-v2' ); ?> &rarr;</a>
			<?php endif; ?>
		</div>

		<?php if ( $archief ) : ?>
			<nav class="news-years" aria-label="<?php esc_attr_e( 'Kies een jaar', 'eboh-v2' ); ?>">
				<?php foreach ( $jaren as $j ) : ?>
					<a class="news-years__item<?php echo $j === $jaar ? ' is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( array( 'archief' => 1, 'jaar' => $j ), get_permalink() ) ); ?>"><?php echo (int) $j; ?></a>
				<?php endforeach; ?>
			</nav>
			<form class="news-search" method="get" action="<?php echo esc_url( get_permalink() ); ?>">
				<?php if ( ! get_option( 'permalink_structure' ) ) : ?>
					<input type="hidden" name="page_id" value="<?php echo (int) get_queried_object_id(); ?>">
				<?php endif; ?>
				<input type="hidden" name="archief" value="1">
				<input type="hidden" name="jaar" value="<?php echo (int) $jaar; ?>">
				<?php if ( $active_cat ) : ?><input type="hidden" name="cat_slug" value="<?php echo esc_attr( $active_cat ); ?>"><?php endif; ?>
				<label class="screen-reader-text" for="news-zoek"><?php esc_html_e( 'Zoek in dit jaar', 'eboh-v2' ); ?></label>
				<input class="news-search__input" id="news-zoek" type="search" name="zoek" value="<?php echo esc_attr( $zoek ); ?>" placeholder="<?php echo esc_attr( sprintf( __( 'Zoek in %d', 'eboh-v2' ), $jaar ) ); ?>">
				<button class="btn" type="submit"><?php esc_html_e( 'Zoeken', 'eboh-v2' ); ?></button>
			</form>
		<?php endif; ?>

		<div class="tabs" style="margin-bottom:40px;">
			<a class="tabs__item <?php echo $active_cat === '' ? 'is-active' : ''; ?>" href="<?php echo esc_url( $basis ); ?>"><?php esc_html_e( 'Alle', 'eboh' ); ?></a>
			<?php foreach ( $cats as $cat ) : ?>
				<a class="tabs__item <?php echo $active_cat === $cat->slug ? 'is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'cat_slug', $cat->slug, $basis ) ); ?>">
					<?php echo esc_html( $cat->name ); ?>
				</a>
			<?php endforeach; ?>
		</div>

		<?php
		$paged = get_query_var( 'paged' ) ? get_query_var( 'paged' ) : 1;
		$args  = array(
			'post_type'      => 'post',
			'posts_per_page' => 9,
			'paged'          => $paged,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);
		if ( $active_cat ) {
			$args['category_name'] = $active_cat;
		}
		if ( $archief ) {
			$args['posts_per_page']      = 12;
			$args['ignore_sticky_posts'] = true;
			if ( $jaar ) {
				$args['year'] = $jaar;
			}
			if ( '' !== $zoek ) {
				$args['s'] = $zoek;
			}
		}
		$news_query = new WP_Query( $args );

		if ( $news_query->have_posts() ) :
			?>
			<div class="news-grid" style="grid-template-columns:repeat(auto-fill,minmax(300px,1fr));">
				<?php while ( $news_query->have_posts() ) : $news_query->the_post(); get_template_part( 'parts/news-card' ); endwhile; ?>
			</div>

			<?php if ( $news_query->max_num_pages > 1 ) : ?>
				<div style="display:flex;justify-content:center;margin-top:48px;gap:10px;">
					<?php
					echo wp_kses_post( paginate_links( array(
						'total'   => $news_query->max_num_pages,
						'current' => $paged,
						'prev_text' => '← Vorige',
						'next_text' => 'Volgende →',
					) ) );
					?>
				</div>
			<?php endif; ?>

		<?php else : ?>
			<p style="text-align:center;padding:60px 20px;font-size:18px;opacity:0.7;"><?php esc_html_e( 'Geen nieuwsberichten gevonden.', 'eboh-v2' ); ?></p>
		<?php endif; wp_reset_postdata(); ?>
	</div>
</main>

<?php get_footer();
