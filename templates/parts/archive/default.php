<?php
/**
 * Default-template for archive-listing.
 *
 * @param array<string,mixed> $attributes List of settings.
 *
 * @package connector-for-propstack
 * @version: 3.3.0
 */

// prevent direct access.
defined( 'ABSPATH' ) || exit;

use ConnectorForPropstack\Propstack\ImmoObject;

?><div class="<?php echo esc_attr( $attributes['classes'] ); ?>">
	<?php
	while ( $attributes['query']->have_posts() ) :
		$attributes['query']->the_post();

		// secure the post-ID.
		$post_id = absint( get_the_id() );

		// get the immo object as an object with the requested language.
		$cfprop_immo_object = \ConnectorForPropstack\Propstack\ImmoObjects::get_instance()->get_object( $post_id, $attributes['lang'] );

		/**
		 * Filter the content of an object in the list, e.g. to use a template of a page builder instead of the template parts.
		 *
		 * An empty string uses the template parts of the attribute "templates".
		 *
		 * @since 3.3.0 Available since 3.3.0.
		 * @param string              $cfprop_entry       The content of the entry.
		 * @param ImmoObject          $cfprop_immo_object The immo object.
		 * @param array<string,mixed> $attributes         List of attributes.
		 */
		$cfprop_entry = (string) apply_filters( 'cfprop_archive_entry_output', '', $cfprop_immo_object, $attributes );

		?>
		<article id="post-<?php echo absint( $post_id ); ?>" class="post-<?php echo absint( $post_id ); ?> post type-<?php echo esc_attr( \ConnectorForPropstack\Propstack\PostTypes\ImmoObject::get_instance()->get_name() ); ?> status-<?php echo esc_attr( get_post_status( $post_id ) ); ?> entry<?php echo '' !== $cfprop_entry ? ' cfprop-entry-template' : ''; ?> <?php echo esc_attr( apply_filters( 'cfprop_object_classes', '', $cfprop_immo_object ) ); ?>" role="region" aria-label="<?php echo esc_attr__( 'Objects', 'connector-for-propstack' ); ?>">
			<?php
			// output the content from the filter, if set.
			if ( '' !== $cfprop_entry ) {
				echo $cfprop_entry; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Output of a page builder, the whole list is escaped by the widget.
			}

			// otherwise output the template parts.
			foreach ( '' === $cfprop_entry ? $attributes['templates'] : array() as $cfprop_template ) {
				/**
				 * Use the template hook to render the object.
				 *
				 * @since 1.0.0 Available since 1.0.0.
				 * @param ImmoObject    $cfprop_immo_object      The immo object as an object.
				 * @param string       $cfprop_template         The template name.
				 * @param array<string,mixed>  $attributes   List of attributes.
				 */
				do_action( 'cfprop_template_' . $cfprop_template, $cfprop_immo_object, $cfprop_template, $attributes );
			}
			?>
		</article>
		<?php
	endwhile;
	?>
</div>
