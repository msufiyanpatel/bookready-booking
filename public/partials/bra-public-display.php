<?php
/**
 * Public booking form partial.
 *
 * @package BookReady
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$title = isset( $atts['title'] ) ? (string) $atts['title'] : __( 'Book an appointment', 'bookready' );
?>
<div class="bra-public" data-blog-id="<?php echo esc_attr( (string) get_current_blog_id() ); ?>">
	<h2 class="bra-public__title"><?php echo esc_html( $title ); ?></h2>
	<div id="bra-booking-root" class="bra-public__root"></div>
</div>
