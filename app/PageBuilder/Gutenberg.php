<?php
/**
 * File to handle support for pagebuilder Gutenberg aka Block Editor.
 *
 * @package connector-for-propstack
 */

namespace ConnectorForPropstack\PageBuilder;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

use ConnectorForPropstack\PageBuilder\Gutenberg\Blocks_Basis;
use ConnectorForPropstack\PageBuilder\Gutenberg\Templates;
use ConnectorForPropstack\Plugin\Helper;
use ConnectorForPropstack\Propstack\ImmoObjects;
use ConnectorForPropstack\Propstack\PostTypes\ImmoObject;
use ConnectorForPropstack\Propstack\Taxonomies;

/**
 * Object to handle the Gutenberg support.
 */
class Gutenberg extends PageBuilder_Base {
	/**
	 * The pagebuilder name.
	 *
	 * @var string
	 */
	protected string $name = 'Gutenberg';

	/**
	 * Variable for an instance of this Singleton object.
	 *
	 * @var ?Gutenberg
	 */
	private static ?Gutenberg $instance = null;

	/**
	 * Return the instance of this Singleton object.
	 */
	public static function get_instance(): Gutenberg {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Initialize this PageBuilder support.
	 *
	 * @return void
	 */
	public function init(): void {
		// add our custom blocks.
		add_action( 'init', array( $this, 'register_blocks' ) );

		// initialize the templates.
		Templates::get_instance()->init();

		// add our custom block category.
		add_filter( 'block_categories_all', array( $this, 'add_block_category' ) );

		// add the concatenated styles of our blocks in classic themes.
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_blocks_css' ) );
		add_action( 'enqueue_block_assets', array( $this, 'enqueue_blocks_css' ) );

		// make the block templates accessible for abilities.
		add_filter( 'cfprop_template_ability_adapters', array( $this, 'add_template_adapter' ) );

		// hide groups whose blocks of this plugin show nothing (via the classes "cfprop-hide-if-empty" and "cfprop-hide-if-no").
		Gutenberg\Hide_Empty_Groups::get_instance()->init();

		// output the CSS for the templates of objects.
		Gutenberg\Template_Styles::get_instance()->init();

		// register our block patterns.
		Gutenberg\Patterns::get_instance()->init();

		// bail if the theme is not a FSE theme with block support.
		if ( ! $this->theme_support_block_templates() ) {
			return;
		}

		// use hooks.
		add_filter( 'render_block_core/post-terms', array( $this, 'prevent_post_term_links' ), 10, 2 );
		add_filter( 'render_block_core/post-featured-image', array( $this, 'use_fallback_thumbnail_image' ), 10, 2 );

		// call parent init.
		parent::init();
	}

	/**
	 * Check if the active theme supports block templates.
	 *
	 * @return bool
	 * @noinspection PhpUndefinedFunctionInspection
	 */
	public function theme_support_block_templates(): bool {
		if (
			! $this->current_theme_is_fse_theme() &&
			( ! function_exists( 'gutenberg_supports_block_templates' ) || ! gutenberg_supports_block_templates() )
		) {
			return false;
		}

		return $this->current_theme_is_fse_theme();
	}

	/**
	 * Check if the current theme is a block theme.
	 *
	 * @return bool
	 * @noinspection PhpUndefinedFunctionInspection
	 */
	private function current_theme_is_fse_theme(): bool {
		$resulting_value = false;
		if ( function_exists( 'wp_is_block_theme' ) ) {
			$resulting_value = (bool) wp_is_block_theme();
		}
		if ( function_exists( 'gutenberg_is_fse_theme' ) ) {
			$resulting_value = (bool) gutenberg_is_fse_theme();
		}

		/**
		 * Filter whether this theme is a block theme (true) or not (false).
		 *
		 * @since 1.0.0 Available since 1.0.0.
		 * @param bool $resulting_value The resulting value.
		 */
		return apply_filters( 'cfprop_is_block_theme', $resulting_value );
	}

	/**
	 * Return the list of available blocks.
	 *
	 * @return array<string>
	 */
	public function get_widgets(): array {
		$list = array(
			'\ConnectorForPropstack\PageBuilder\Gutenberg\Blocks\Archive',
			'\ConnectorForPropstack\PageBuilder\Gutenberg\Blocks\Broker_Field',
			'\ConnectorForPropstack\PageBuilder\Gutenberg\Blocks\Description',
			'\ConnectorForPropstack\PageBuilder\Gutenberg\Blocks\Energy_Scale',
			'\ConnectorForPropstack\PageBuilder\Gutenberg\Blocks\Field',
			'\ConnectorForPropstack\PageBuilder\Gutenberg\Blocks\Filter',
			'\ConnectorForPropstack\PageBuilder\Gutenberg\Blocks\Gallery',
			'\ConnectorForPropstack\PageBuilder\Gutenberg\Blocks\Inquiry_Button',
			'\ConnectorForPropstack\PageBuilder\Gutenberg\Blocks\Map',
			'\ConnectorForPropstack\PageBuilder\Gutenberg\Blocks\Similar_Objects',
			'\ConnectorForPropstack\PageBuilder\Gutenberg\Blocks\Single',
		);

		/**
		 * Filter the list of available Gutenberg blocks.
		 *
		 * @since 1.0.0 Available since 1.0.0.
		 * @param array<int,string> $list List of blocks.
		 */
		return apply_filters( 'cfprop_gutenberg_blocks', $list );
	}

	/**
	 * Add our custom blocks.
	 *
	 * @return void
	 */
	public function register_blocks(): void {
		foreach ( $this->get_widgets() as $block_class_name ) {
			// extend the class name to match callable.
			$class_name = $block_class_name . '::get_instance';

			// bail if it is not callable.
			if ( ! is_callable( $class_name ) ) {
				continue;
			}

			// initiate object.
			$obj = $class_name();

			// bail if the object is not a "Blocks_Basis".
			if ( ! $obj instanceof Blocks_Basis ) {
				continue;
			}

			// run registering of this block.
			$obj->register();
		}
	}

	/**
	 * Enqueue the concatenated styles of our blocks in classic themes.
	 *
	 * In classic themes the styles of the single blocks are deregistered (see Blocks_Basis::register()), so we
	 * use the concatenated file "css/blocks.css" instead, which is generated during the build.
	 *
	 * @return void
	 */
	public function enqueue_blocks_css(): void {
		// bail if this is a block theme, it uses the styles of the single blocks.
		if ( Helper::theme_is_fse_theme() ) {
			return;
		}

		// get the path.
		$path = Helper::get_plugin_path() . 'css/blocks.css';

		// bail if the file does not exist.
		if ( ! file_exists( $path ) ) {
			return;
		}

		// enqueue the file.
		wp_enqueue_style(
			'connector-for-propstack-blocks',
			Helper::get_plugin_url() . 'css/blocks.css',
			array(),
			Helper::get_file_version( $path )
		);
	}

	/**
	 * Remove our own templates on uninstallation.
	 *
	 * @return void
	 */
	public function uninstall(): void {
		Templates::get_instance()->remove_db_templates();
	}

	/**
	 * Add our custom block category for all of our own widgets.
	 *
	 * @param array<int,array<string,mixed>> $block_categories List of block categories.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public function add_block_category( array $block_categories ): array {
		// add our custom block category.
		$block_categories[] = array(
			'slug'  => 'connector-for-propstack',
			'title' => __( 'Connector for Propstack', 'connector-for-propstack' ),
		);

		// return the resulting list.
		return $block_categories;
	}

	/**
	 * Prevent the linking of our own taxonomies in core post-term block.
	 *
	 * @param string              $block_content The content.
	 * @param array<string,mixed> $block The block configuration.
	 *
	 * @return string
	 */
	public function prevent_post_term_links( string $block_content, array $block ): string {
		// bail if no term is set.
		if ( empty( $block['attrs']['term'] ) || ! is_string( $block['attrs']['term'] ) ) {
			return $block_content;
		}

		// bail if the used term is none of our taxonomies.
		if ( ! array_key_exists( $block['attrs']['term'], Taxonomies::get_instance()->get_taxonomies() ) ) {
			return $block_content;
		}

		// remove the links.
		$new_content = preg_replace(
			'/<a[^>]*>(.*?)<\/a>/i',
			'$1',
			$block_content
		);

		// bail if replacement was not successful.
		if ( ! is_string( $new_content ) ) {
			return '';
		}

		// return the content without link.
		return $new_content;
	}

	/**
	 * Use a fallback image if no thumbnail is available for our immo object.
	 *
	 * @param string              $block_content The content.
	 * @param array<string,mixed> $block The block configuration.
	 *
	 * @return string
	 */
	public function use_fallback_thumbnail_image( string $block_content, array $block ): string {
		// bail if an image is available.
		if ( has_post_thumbnail() ) {
			return $block_content;
		}

		// get the ID.
		$post_id = get_the_ID();

		// bail if no post ID could be loaded.
		if ( ! $post_id ) {
			return $block_content;
		}

		// bail if this is not an immo object.
		if ( get_post_type( $post_id ) !== ImmoObject::get_instance()->get_name() ) {
			return $block_content;
		}

		// get the fallback image.
		$attachment_id = ImmoObject::get_instance()->get_example_image_id();

		// bail if no fallback image is available.
		if ( 0 === $attachment_id ) {
			return $block_content;
		}

		// get the image.
		$image = wp_get_attachment_image( $attachment_id, isset( $block['attrs']['sizeSlug'] ) ? $block['attrs']['sizeSlug'] : 'full' );

		// link the image, if set.
		if ( isset( $block['attrs']['isLink'] ) && $block['attrs']['isLink'] ) {
			// get the link target.
			$url = (string) get_permalink( $post_id );

			// return the fallback image with a link.
			return '<figure class="cfprop-thumbnail wp-block-post-featured-image"><a href="' . esc_url( $url ) . '">' . wp_kses_post( $image ) . '</a></figure>';
		}

		// return the fallback image without a link.
		return '<figure class="cfprop-thumbnail wp-block-post-featured-image">' . wp_kses_post( $image ) . '</figure>';
	}

	/**
	 * Add the adapter, which makes the block templates accessible for abilities.
	 *
	 * @param mixed $adapters List of adapters (array<int,\ConnectorForPropstack\Propstack\Template_Adapter_Base>).
	 *
	 * @return array<int,\ConnectorForPropstack\Propstack\Template_Adapter_Base>
	 */
	public function add_template_adapter( mixed $adapters ): array {
		// use an empty list if the given value is not an array (e.g., if this hook is called with an unexpected value).
		if ( ! is_array( $adapters ) ) {
			$adapters = array();
		}

		// add our adapter.
		$adapters[] = new Gutenberg\Template_Adapter();
		return $adapters;
	}
}
