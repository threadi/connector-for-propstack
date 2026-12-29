<?php
/**
 * File to handle the menu item for inquiries, which shows what is possible with Connector for Propstack Pro.
 *
 * @package connector-for-propstack
 */

declare(strict_types=1);

namespace ConnectorForPropstack\Plugin\Admin;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

use ConnectorForPropstack\Plugin\Helper;
use ConnectorForPropstack\Plugin\Settings;
use ConnectorForPropstack\Plugin\Setup;
use ConnectorForPropstack\Propstack\KnowledgeCenter;
use ConnectorForPropstack\Propstack\PostTypes\ImmoObject;
use ConnectorForPropstack\Propstack\Taxonomies\Broker;

/**
 * Object to handle the menu item for inquiries.
 */
class Inquiries {
	/**
	 * The slug of the page.
	 *
	 * @var string
	 */
	public const PAGE_SLUG = 'cfprop_inquiries';

	/**
	 * Instance of this object.
	 *
	 * @var ?Inquiries
	 */
	private static ?Inquiries $instance = null;

	/**
	 * Constructor for this object.
	 */
	private function __construct() {}

	/**
	 * Prevent cloning of this object.
	 *
	 * @return void
	 */
	private function __clone() {}

	/**
	 * Return the instance of this Singleton object.
	 *
	 * @return Inquiries
	 */
	public static function get_instance(): Inquiries {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Initialize this object.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ), 20 );
	}

	/**
	 * Add the menu item after the brokers in the menu of the objects.
	 *
	 * Connector for Propstack Pro hides it via "cfprop_hide_pro_hints" and adds its own menu item.
	 *
	 * @return void
	 */
	public function add_menu(): void {
		// bail if the setup is not completed (the menu of the objects does not exist).
		if ( ! Setup::get_instance()->is_completed() ) {
			return;
		}

		// bail if hints for the Pro plugin should not be shown.
		if ( ! Helper::show_pro_hints() ) {
			return;
		}

		// add the page.
		add_submenu_page(
			'edit.php?post_type=' . ImmoObject::get_instance()->get_name(),
			__( 'Inquiries', 'connector-for-propstack' ),
			__( 'Inquiries', 'connector-for-propstack' ),
			Settings::get_instance()->get_settings_obj()->get_capability(),
			self::PAGE_SLUG,
			array( $this, 'show_page' ),
			$this->get_menu_position()
		);
	}

	/**
	 * Return the position after the brokers in the menu of the objects.
	 *
	 * @return int|null The position or null for the end of the menu, if the brokers are not in the menu.
	 */
	private function get_menu_position(): ?int {
		global $submenu;

		// get the menu of the objects.
		$items = $submenu[ 'edit.php?post_type=' . ImmoObject::get_instance()->get_name() ] ?? array();

		// search for the brokers.
		foreach ( array_values( $items ) as $index => $item ) {
			if ( str_contains( (string) $item[2], 'taxonomy=' . Broker::get_instance()->get_name() . '&' ) ) {
				return $index + 1;
			}
		}

		// return null if the brokers are not in the menu.
		return null;
	}

	/**
	 * Show the page.
	 *
	 * @return void
	 */
	public function show_page(): void {
		?>
		<div class="wrap cfprop-inquiries">
			<h1><?php echo esc_html__( 'Inquiries', 'connector-for-propstack' ); ?></h1>
			<div class="card">
				<h2><span class="cfprop-pro-hint"><?php echo esc_html__( 'Inquiry forms in the Pro version', 'connector-for-propstack' ); ?></span></h2>
				<p><?php echo esc_html__( 'With Connector for Propstack Pro, the forms of your website send inquiries directly to Propstack:', 'connector-for-propstack' ); ?></p>
				<ul>
					<li><strong><?php echo esc_html__( 'Inquiries from interested parties:', 'connector-for-propstack' ); ?></strong> <?php echo esc_html__( 'Propstack creates a contact and links it to the requested object.', 'connector-for-propstack' ); ?></li>
					<li><strong><?php echo esc_html__( 'Valuation requests from owners:', 'connector-for-propstack' ); ?></strong> <?php echo esc_html__( 'Propstack creates a contact and a new object with the data of the property.', 'connector-for-propstack' ); ?></li>
				</ul>
				<p><?php echo esc_html__( 'You keep using your form plugin, e.g. Contact Form 7, WPForms, Gravity Forms, Fluent Forms, Ninja Forms or Elementor Forms.', 'connector-for-propstack' ); ?></p>
				<p><a href="<?php echo esc_url( Helper::get_pro_url() ); ?>" target="_blank" class="button button-primary"><?php echo esc_html__( 'Learn more about Pro (opens a new window)', 'connector-for-propstack' ); ?></a></p>
			</div>
			<div class="card">
				<h2><?php echo esc_html__( 'Already possible: the inquiry button', 'connector-for-propstack' ); ?></h2>
				<p><?php echo esc_html__( 'The button for inquiries in the view of your objects opens an email to the broker of the object. In its settings, you can also link it to your own contact page.', 'connector-for-propstack' ); ?></p>
				<p><?php echo wp_kses_post( KnowledgeCenter::get_instance()->get_link( 'edit_view', __( 'Where do I edit the view of my objects?', 'connector-for-propstack' ) ) ); ?></p>
			</div>
		</div>
		<?php
	}
}
