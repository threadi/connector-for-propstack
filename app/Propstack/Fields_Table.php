<?php
/**
 * File to handle the table with fields in the settings.
 *
 * @package connector-for-propstack
 */

namespace ConnectorForPropstack\Propstack;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

use ConnectorForPropstack\Propstack\Taxonomies\ObjectTypes\Object_Type_Base;
use easySettingsForWordPress\Fields\Checkboxes;
use easySettingsForWordPress\Setting;

/**
 * Object to show the fields of an object type or taxonomy grouped by their category with checkboxes.
 *
 * The value is the list of checked fields, like for each other list of checkboxes. The DataView therefore shows the
 * fields as usual list of checkboxes.
 */
class Fields_Table extends Checkboxes {
	/**
	 * The object type or taxonomy.
	 *
	 * @var Object_Type_Base|Taxonomy|null
	 */
	private Object_Type_Base|Taxonomy|null $owner = null;

	/**
	 * The prefix of the option (one of the constants in Field_Visibility).
	 *
	 * @var string
	 */
	private string $prefix = Field_Visibility::DISABLED;

	/**
	 * The setting which is shown as additional column of this table.
	 *
	 * @var Setting|null
	 */
	private ?Setting $additional_setting = null;

	/**
	 * Marker if this field is shown as column of another table.
	 *
	 * @var bool
	 */
	private bool $is_column = false;

	/**
	 * Set the object type or taxonomy and what is configured for its fields.
	 *
	 * @param string                    $prefix The prefix of the option (one of the constants in Field_Visibility).
	 * @param Object_Type_Base|Taxonomy $owner  The object type or taxonomy.
	 *
	 * @return void
	 */
	public function set_owner( string $prefix, Object_Type_Base|Taxonomy $owner ): void {
		$this->prefix = $prefix;
		$this->owner  = $owner;
	}

	/**
	 * Show another setting with a field of this type as additional column.
	 *
	 * @param Setting $setting The setting.
	 *
	 * @return void
	 */
	public function set_additional_setting( Setting $setting ): void {
		$this->additional_setting = $setting;
		$field                    = $setting->get_field();
		if ( $field instanceof self ) {
			$field->is_column = true;
		}
	}

	/**
	 * Return the options: the fields, which could be changed. They are collected on demand, as this is only necessary
	 * if the settings are shown or saved.
	 *
	 * @return array<string,string|array<string,string>>
	 */
	public function get_options(): array {
		if ( null === $this->owner ) {
			return array();
		}

		$options = array();
		foreach ( self::get_groups( Field_Visibility::get_instance()->get_configurable_fields( $this->owner ) ) as $group ) {
			foreach ( $group['fields'] as $field ) {
				if ( $field->do_not_disable() ) {
					continue;
				}
				$options[ $field->get_name() ] = array(
					'label'       => $field->get_label(),
					'description' => $this->get_option_description( $field, $group['label'] ),
				);
			}
		}
		return $options;
	}

	/**
	 * Return the description of a single field for the DataView: its category, its internal name and an example.
	 *
	 * @param Field_Base $field The field.
	 * @param string     $group The label of the category.
	 *
	 * @return string
	 */
	private function get_option_description( Field_Base $field, string $group ): string {
		$description = esc_html( $group ) . ' &middot; <code>' . esc_html( $field->get_name() ) . '</code>';

		// bail if no example is available.
		$example = Fields::get_instance()->get_example( $field->get_name() );
		if ( '' === $example ) {
			return $description;
		}

		// show long texts shortened and icons (e.g. for "yes") as they are.
		$text = wp_trim_words( $example, 10 );
		return $description . ' &middot; <span class="cfprop-fields-example">' . ( '' !== $text ? esc_html( $text ) : wp_kses_post( $example ) ) . '</span>';
	}

	/**
	 * Return the HTML-code to display this field.
	 *
	 * @param array<string,mixed> $attr Attributes for this field.
	 *
	 * @return void
	 */
	public function display( array $attr ): void {
		// bail if this is shown as column of another table.
		if ( $this->is_column ) {
			return;
		}

		// bail if no setting object is set.
		if ( null === $this->owner || empty( $attr['setting'] ) || ! $attr['setting'] instanceof Setting ) {
			return;
		}

		// show the description.
		if ( ! empty( $this->get_description() ) ) {
			echo '<p>' . wp_kses_post( $this->get_description() ) . '</p>';
		}

		// collect the columns with checkboxes.
		$columns = array();
		foreach ( array_filter( array( $attr['setting'], $this->additional_setting ) ) as $setting ) {
			$field = $setting->get_field();
			if ( ! $field instanceof self ) {
				continue;
			}
			$values    = $setting->get_value();
			$columns[] = array(
				'name'     => $setting->get_name(),
				'title'    => $field->get_title(),
				'values'   => is_array( $values ) ? $values : array(),
				'readonly' => $field->is_readonly(),
			);
		}

		// show the table.
		echo self::get_html( Field_Visibility::get_instance()->get_configurable_fields( $this->owner ), $columns ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the method.
	}

	/**
	 * The sanitize callback for this field.
	 *
	 * @param mixed $value The value to save.
	 *
	 * @return array<string,mixed>
	 */
	public function default_sanitize_callback( mixed $value ): array {
		// nothing has been submitted, as the fields are readonly: keep the actual value.
		if ( null === $value && null !== $this->owner ) {
			$value = get_option( Field_Visibility::get_instance()->get_option_name( $this->prefix, $this->owner ), array() );
			return is_array( $value ) ? $value : array();
		}

		// the value only contains the differences to the defaults (e.g. during the update of the plugin).
		if ( is_array( $value ) && Field_Visibility::get_instance()->is_converted( $value ) ) {
			return $value;
		}

		// ignore unchecked fields, the parent would handle them as checked.
		if ( is_array( $value ) && ! array_is_list( $value ) ) {
			$value = array_filter( $value );
		}

		return parent::default_sanitize_callback( $value );
	}

	/**
	 * Return the given fields grouped by their category in the order of the categories.
	 *
	 * @param array<int|string,Field_Base> $fields The fields.
	 *
	 * @return array<string,array{label:string,fields:array<int,Field_Base>}>
	 */
	public static function get_groups( array $fields ): array {
		// prepare the groups in the order of the categories.
		$groups = array();
		foreach ( FieldCategories::get_instance()->get_categories_as_objects() as $category ) {
			$groups[ $category->get_name() ] = array(
				'label'  => $category->get_label(),
				'fields' => array(),
			);
		}

		// add the fields.
		foreach ( $fields as $field ) {
			$category = $field->get_category();
			if ( ! isset( $groups[ $category->get_name() ] ) ) {
				$groups[ $category->get_name() ] = array(
					'label'  => $category->get_label(),
					'fields' => array(),
				);
			}
			$groups[ $category->get_name() ]['fields'][] = $field;
		}

		// return only the groups with fields.
		return array_filter( $groups, static fn( array $group ): bool => ! empty( $group['fields'] ) );
	}

	/**
	 * Return the HTML-code for a list of fields grouped by their category.
	 *
	 * The search and the filter are added via JavaScript (see admin/main.js), the list is usable without them.
	 *
	 * @param array<int|string,Field_Base>                                                            $fields  The fields.
	 * @param array<int,array{name:string,title:string,values:array<int|string,mixed>,readonly:bool}> $columns The columns with checkboxes.
	 *
	 * @return string
	 */
	public static function get_html( array $fields, array $columns = array() ): string {
		$html = '<div class="cfprop-fields">';

		// submit an empty value, if no field is checked. Readonly columns are not submitted, so their value is kept.
		foreach ( $columns as $column ) {
			if ( ! $column['readonly'] ) {
				$html .= '<input type="hidden" name="' . esc_attr( $column['name'] ) . '" value="">';
			}
		}

		// show each group, only the first one is open.
		$open = ' open';
		foreach ( self::get_groups( $fields ) as $group ) {
			$html .= '<details class="cfprop-fields-group"' . $open . '>';
			$html .= '<summary>' . esc_html( $group['label'] ) . ' <span class="cfprop-fields-count">(' . count( $group['fields'] ) . ')</span></summary>';
			$html .= '<table class="widefat striped"><thead><tr>';
			$html .= '<th scope="col">' . esc_html__( 'The field', 'connector-for-propstack' ) . '</th>';
			$html .= '<th scope="col">' . esc_html__( 'Internal name', 'connector-for-propstack' ) . '</th>';
			foreach ( $columns as $column ) {
				$html .= '<th scope="col">' . esc_html( $column['title'] ) . '</th>';
			}
			$html .= '<th scope="col">' . esc_html__( 'Example from your objects', 'connector-for-propstack' ) . '</th>';
			$html .= '</tr></thead><tbody>';
			foreach ( $group['fields'] as $field ) {
				$html .= self::get_row( $field, $columns );
			}
			$html .= '</tbody></table></details>';
			$open  = '';
		}

		// return the resulting list.
		return $html . '</div>';
	}

	/**
	 * Return the HTML-code for the row of a single field.
	 *
	 * @param Field_Base                                                                              $field   The field.
	 * @param array<int,array{name:string,title:string,values:array<int|string,mixed>,readonly:bool}> $columns The columns with checkboxes.
	 *
	 * @return string
	 */
	private static function get_row( Field_Base $field, array $columns ): string {
		$name    = $field->get_name();
		$example = Fields::get_instance()->get_example( $name );

		$html  = '<tr data-field="' . esc_attr( $field->get_label() . ' ' . $name ) . '" data-example="' . ( '' !== $example ? '1' : '0' ) . '">';
		$html .= '<th scope="row">' . esc_html( $field->get_label() ) . '</th>';
		$html .= '<td><code data-copied-label="' . esc_attr__( 'copied', 'connector-for-propstack' ) . '" title="' . esc_attr__( 'Click to copy this code in your clipboard', 'connector-for-propstack' ) . '">' . esc_html( $name ) . '</code></td>';
		foreach ( $columns as $column ) {
			$html .= '<td><input type="checkbox" name="' . esc_attr( $column['name'] . '[' . $name . ']' ) . '" value="1" aria-label="' . esc_attr( $column['title'] . ': ' . $field->get_label() ) . '"' . checked( ! empty( $column['values'][ $name ] ), true, false ) . disabled( $column['readonly'] || $field->do_not_disable(), true, false ) . '></td>';
		}
		$html .= '<td>' . wp_kses_post( $example ) . '</td>';

		return $html . '</tr>';
	}
}
