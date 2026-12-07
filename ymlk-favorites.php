<?php
/**
 * Plugin Name: YMLK Favorites
 * Description: Lets shoppers save products to a favourites list. Guests: saved in their browser (no account needed, no server load). Logged-in customers: saved to their account and merged from the browser when they log in. Developed by YMLK Technologies.
 * Version: 1.0.1
 * Author: YMLK Technologies
 * Author URI: https://ymlktechnologies.com
 * Requires Plugins: woocommerce
 * Text Domain: ymlk-favorites
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'YMLK_FAV_VER', '1.0.1' );
define( 'YMLK_FAV_HEART', '#E0245E' );
define( 'YMLK_FAV_META', '_ymlk_favorites' );
define( 'YMLK_FAV_MAX', 200 );

require_once __DIR__ . '/includes/class-updater.php';
YMLK_FAV_GH_Updater::init( __FILE__, YMLK_FAV_VER );

function ymlk_fav_settings() {
	return wp_parse_args(
		(array) get_option( 'ymlk_fav_settings', array() ),
		array(
			'label'       => 'Favourites',
			'page_id'     => 0,
			'header_icon' => 'yes',
			'header_count' => 'no',
			'single_btn'  => 'yes',
			'heart'       => YMLK_FAV_HEART,
			'accent'      => '', // Empty = use the site's main theme colour.
		)
	);
}

// 1.0.0 saved a fixed purple as the accent on activation; from 1.0.1 the Favourites page follows the site's own colour.
add_action( 'plugins_loaded', function () {
	$done = get_option( 'ymlk_fav_db', '1.0.0' );
	if ( version_compare( $done, '1.0.1', '<' ) ) {
		$s = get_option( 'ymlk_fav_settings' );
		if ( is_array( $s ) ) {
			if ( isset( $s['accent'] ) && '#6413ae' === strtolower( $s['accent'] ) ) {
				$s['accent'] = '';
			}
			if ( empty( $s['heart'] ) ) {
				$s['heart'] = YMLK_FAV_HEART;
			}
			update_option( 'ymlk_fav_settings', $s );
		}
		update_option( 'ymlk_fav_db', '1.0.1' );
	}
} );

function ymlk_fav_page_url() {
	$s = ymlk_fav_settings();
	return $s['page_id'] ? get_permalink( (int) $s['page_id'] ) : home_url( '/favourites/' );
}

add_action( 'admin_menu', function () {
	add_submenu_page( 'woocommerce', 'YMLK Favorites', 'YMLK Favorites', 'manage_woocommerce', 'ymlk-favorites', 'ymlk_fav_settings_page' );
} );

add_action( 'admin_init', function () {
	register_setting(
		'ymlk_fav',
		'ymlk_fav_settings',
		array(
			'sanitize_callback' => function ( $in ) {
				$in = (array) $in;
				return array(
					'label'       => sanitize_text_field( $in['label'] ?? 'Favourites' ) ?: 'Favourites',
					'page_id'     => absint( $in['page_id'] ?? 0 ),
					'header_icon' => empty( $in['header_icon'] ) ? 'no' : 'yes',
					'header_count' => empty( $in['header_count'] ) ? 'no' : 'yes',
					'single_btn'  => empty( $in['single_btn'] ) ? 'no' : 'yes',
					'heart'       => sanitize_hex_color( $in['heart'] ?? '' ) ?: YMLK_FAV_HEART,
					'accent'      => empty( $in['accent_custom'] ) ? '' : ( sanitize_hex_color( $in['accent'] ?? '' ) ?: '' ),
				);
			},
		)
	);
} );

function ymlk_fav_settings_page() {
	$s = ymlk_fav_settings();
	?>
	<div class="wrap">
		<h1>YMLK Favorites</h1>
		<p>Shoppers tap the heart on any product to save it. Guests' favourites are kept in their browser; logged-in customers' favourites are saved to their account.</p>
		<form method="post" action="options.php">
			<?php settings_fields( 'ymlk_fav' ); ?>
			<table class="form-table">
				<tr><th><label for="yfav-label">Name shown to shoppers</label></th><td><input id="yfav-label" class="regular-text" name="ymlk_fav_settings[label]" value="<?php echo esc_attr( $s['label'] ); ?>"></td></tr>
				<tr><th>Favourites page</th><td><?php wp_dropdown_pages( array( 'name' => 'ymlk_fav_settings[page_id]', 'selected' => (int) $s['page_id'], 'show_option_none' => '— Select —', 'option_none_value' => 0 ) ); ?><p class="description">The page must contain the shortcode <code>[ymlk_favorites]</code>.</p></td></tr>
				<tr><th>Header heart icon</th><td><label><input type="checkbox" name="ymlk_fav_settings[header_icon]" value="1" <?php checked( 'yes', $s['header_icon'] ); ?>> Show a heart with a counter next to the account icon (Astra header). Other themes can use the <code>[ymlk_favorites_icon]</code> shortcode.</label></td></tr>
				<tr><th>Header counter</th><td><label><input type="checkbox" name="ymlk_fav_settings[header_count]" value="1" <?php checked( 'yes', $s['header_count'] ); ?>> Show the number of saved items on the header heart (off by default, so it isn't mistaken for the cart).</label></td></tr>
				<tr><th>Product page button</th><td><label><input type="checkbox" name="ymlk_fav_settings[single_btn]" value="1" <?php checked( 'yes', $s['single_btn'] ); ?>> Show an "Add to favourites" button under Add to cart.</label></td></tr>
				<tr><th><label for="yfav-heart">Heart colour</label></th><td><input id="yfav-heart" type="color" name="ymlk_fav_settings[heart]" value="<?php echo esc_attr( $s['heart'] ); ?>"><p class="description">Used for the hearts on products, the product-page button and the header heart. Default red.</p></td></tr>
				<tr><th><label for="yfav-accent">Favourites page colour</label></th><td><label><input type="checkbox" name="ymlk_fav_settings[accent_custom]" value="1" <?php checked( '' !== $s['accent'] ); ?>> Use a custom colour</label> <input id="yfav-accent" type="color" name="ymlk_fav_settings[accent]" value="<?php echo esc_attr( $s['accent'] ? $s['accent'] : '#333333' ); ?>"><p class="description">Prices, links and highlights on the Favourites page. Leave unticked to use the website's own main colour.</p></td></tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

function ymlk_fav_get( $user_id ) {
	$v = get_user_meta( $user_id, YMLK_FAV_META, true );
	return is_array( $v ) ? array_values( array_unique( array_map( 'absint', $v ) ) ) : array();
}

function ymlk_fav_clean( $ids ) {
	$ids = array_slice( array_values( array_unique( array_filter( array_map( 'absint', (array) $ids ) ) ) ), 0, YMLK_FAV_MAX );
	return array_values(
		array_filter(
			$ids,
			function ( $id ) {
				return 'product' === get_post_type( $id ) && 'publish' === get_post_status( $id );
			}
		)
	);
}

function ymlk_fav_ids_from_request() {
	$raw = isset( $_POST['ids'] ) ? sanitize_text_field( wp_unslash( $_POST['ids'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	return ymlk_fav_clean( explode( ',', $raw ) );
}

add_action( 'wp_ajax_ymlk_fav_get', function () {
	check_ajax_referer( 'ymlk_fav', 'nonce' );
	wp_send_json_success( array( 'ids' => ymlk_fav_get( get_current_user_id() ) ) );
} );

add_action( 'wp_ajax_ymlk_fav_save', function () {
	check_ajax_referer( 'ymlk_fav', 'nonce' );
	$ids = ymlk_fav_ids_from_request();
	update_user_meta( get_current_user_id(), YMLK_FAV_META, $ids );
	wp_send_json_success( array( 'ids' => $ids ) );
} );

function ymlk_fav_products_ajax() {
	$items = array();
	foreach ( array_slice( ymlk_fav_ids_from_request(), 0, 100 ) as $id ) {
		$p = wc_get_product( $id );
		if ( ! $p || 'hidden' === $p->get_catalog_visibility() ) {
			continue;
		}
		$items[] = array(
			'id'   => $id,
			'html' => ymlk_fav_row( $p ),
		);
	}
	wp_send_json_success( array( 'items' => $items ) );
}
add_action( 'wp_ajax_ymlk_fav_products', 'ymlk_fav_products_ajax' );
add_action( 'wp_ajax_nopriv_ymlk_fav_products', 'ymlk_fav_products_ajax' );

function ymlk_fav_row( $p ) {
	global $product;
	if ( ! function_exists( 'woocommerce_template_loop_add_to_cart' ) && function_exists( 'WC' ) ) {
		WC()->include_template_functions();
	}
	$prev    = $product;
	$product = $p; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	ob_start();
	woocommerce_template_loop_add_to_cart();
	$btn     = ob_get_clean();
	$product = $prev; // phpcs:ignore WordPress.WP.GlobalVariablesOverride

	$id    = $p->get_id();
	$link  = get_permalink( $id );
	$stock = $p->is_in_stock() ? '<span class="yfav-stock in">In stock</span>' : '<span class="yfav-stock out">Out of stock</span>';

	return '<div class="yfav-item" data-yfav-item="' . esc_attr( $id ) . '">'
		. '<a class="yfav-thumb" href="' . esc_url( $link ) . '">' . $p->get_image( 'woocommerce_thumbnail' ) . '</a>'
		. '<div class="yfav-info"><a class="yfav-name" href="' . esc_url( $link ) . '">' . esc_html( $p->get_name() ) . '</a>'
		. '<div class="yfav-price">' . wp_kses_post( $p->get_price_html() ) . '</div>' . $stock . '</div>'
		. '<div class="yfav-actions">' . $btn . '<button type="button" class="yfav-remove" data-yfav-remove="' . esc_attr( $id ) . '">Remove</button></div>'
		. '</div>';
}

add_action( 'wp_enqueue_scripts', function () {
	if ( ! function_exists( 'WC' ) ) {
		return;
	}
	$s   = ymlk_fav_settings();
	$url = plugin_dir_url( __FILE__ );
	wp_enqueue_style( 'ymlk-favorites', $url . 'assets/favorites.css', array(), YMLK_FAV_VER . '.' . filemtime( __DIR__ . '/assets/favorites.css' ) );
	wp_add_inline_style( 'ymlk-favorites', ':root{--yfav-heart:' . esc_attr( $s['heart'] ) . ';' . ( $s['accent'] ? '--yfav-accent:' . esc_attr( $s['accent'] ) . ';' : '' ) . '}' );
	wp_enqueue_script( 'ymlk-favorites', $url . 'assets/favorites.js', array(), YMLK_FAV_VER . '.' . filemtime( __DIR__ . '/assets/favorites.js' ), true );

	$logged = is_user_logged_in();
	wp_localize_script(
		'ymlk-favorites',
		'YMLKFav',
		array(
			'ajax'       => admin_url( 'admin-ajax.php' ),
			'loggedIn'   => $logged ? 1 : 0,
			'nonce'      => $logged ? wp_create_nonce( 'ymlk_fav' ) : '',
			'u'          => $logged ? substr( md5( get_current_user_id() . wp_salt( 'auth' ) ), 0, 12 ) : '',
			'max'        => YMLK_FAV_MAX,
			'pageUrl'    => ymlk_fav_page_url(),
			'shopUrl'    => wc_get_page_permalink( 'shop' ),
			'accountUrl' => wc_get_page_permalink( 'myaccount' ),
			'headerIcon' => 'yes' === $s['header_icon'] ? 1 : 0,
			'showCount'  => 'yes' === $s['header_count'] ? 1 : 0,
			'label'      => $s['label'],
			'i18n'       => array(
				'add'     => 'Add to ' . strtolower( $s['label'] ),
				'remove'  => 'Remove from ' . strtolower( $s['label'] ),
				'added'   => 'Added to your ' . strtolower( $s['label'] ),
				'removed' => 'Removed from your ' . strtolower( $s['label'] ),
				'view'    => 'View',
				'saved'   => 'Saved to ' . strtolower( $s['label'] ),
			),
		)
	);

	if ( is_page() && has_shortcode( (string) get_post_field( 'post_content', get_the_ID() ), 'ymlk_favorites' ) || ( $s['page_id'] && is_page( (int) $s['page_id'] ) ) ) {
		wp_enqueue_script( 'wc-add-to-cart' );
	}
} );

add_action( 'woocommerce_after_add_to_cart_form', function () {
	$s = ymlk_fav_settings();
	if ( 'yes' !== $s['single_btn'] ) {
		return;
	}
	global $product;
	if ( ! $product ) {
		return;
	}
	printf(
		'<button type="button" class="yfav-single" data-yfav="%1$d" aria-pressed="false">%2$s<span class="yfav-single-text">%3$s</span></button>',
		(int) $product->get_id(),
		ymlk_fav_heart_svg(), // phpcs:ignore WordPress.Security.EscapeOutput
		esc_html( 'Add to ' . strtolower( $s['label'] ) )
	);
} );

function ymlk_fav_heart_svg() {
	return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 20.5s-7.2-4.4-9.3-8.9C1.3 8.4 3.3 4.8 6.9 4.8c2 0 3.4 1 4.2 2.4.8-1.4 2.2-2.4 4.2-2.4 3.6 0 5.6 3.6 4.2 6.8-2.1 4.5-7.5 8.9-7.5 8.9z"/></svg>';
}

add_shortcode( 'ymlk_favorites', function () {
	return '<div class="yfav-page" data-yfav-page><div class="yfav-loading">Loading your ' . esc_html( strtolower( ymlk_fav_settings()['label'] ) ) . '&hellip;</div></div>';
} );

add_shortcode( 'ymlk_favorites_icon', function () {
	return '<a class="yfav-header" href="' . esc_url( ymlk_fav_page_url() ) . '" aria-label="' . esc_attr( ymlk_fav_settings()['label'] ) . '">' . ymlk_fav_heart_svg() . '<span class="yfav-count" hidden>0</span></a>';
} );

register_activation_hook( __FILE__, function () {
	$s = ymlk_fav_settings();
	if ( $s['page_id'] && get_post( $s['page_id'] ) ) {
		return;
	}
	$existing = get_page_by_path( 'favourites' );
	$page_id  = $existing ? $existing->ID : wp_insert_post(
		array(
			'post_title'   => 'Favourites',
			'post_name'    => 'favourites',
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_content' => '[ymlk_favorites]',
		)
	);
	$s['page_id'] = (int) $page_id;
	update_option( 'ymlk_fav_settings', $s );
} );