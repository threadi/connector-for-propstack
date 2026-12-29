<?php
/**
 * Template to show objects, which are similar to the actual one.
 *
 * @param array<string,mixed>  $attributes List of settings.
 * @param array<string,string> $texts      The title and the text if no objects are available.
 * @param string               $list       The output of the objects in the design of the list of objects.
 *
 * @package connector-for-propstack
 * @version: 3.3.0
 */

// prevent direct access.
defined( 'ABSPATH' ) || exit;

?><div class="<?php echo esc_attr( $attributes['classes'] ); ?>">
	<?php
	// show the title, if set.
	if ( '' !== $texts['title'] ) {
		?>
		<h2 class="cfprop-similar-objects-title"><?php echo esc_html( $texts['title'] ); ?></h2>
		<?php
	}

	// show the objects or the text, if there are none.
	if ( '' !== $list ) {
		echo $list; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Output of our own list, the whole widget is escaped on output.
	} else {
		?>
		<p class="cfprop-similar-objects-empty"><?php echo esc_html( $texts['empty'] ); ?></p>
		<?php
	}
	?>
</div>
