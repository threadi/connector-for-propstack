# Hooks

- [Actions](#actions)
- [Filters](#filters)

## Actions

### `cfprop_api_key_changed`

*Run if the used API key has been changed via the constant "CFPROP_API_KEY".*

Hint: changes of the setting are announced by the hooks "add_option_propstack_connector_api_key"
and "update_option_propstack_connector_api_key" of WordPress.


**Changelog**

Version | Description
------- | -----------
`4.0.0` | Available since 4.0.0.

Source: [app/Plugin/Api_Key.php](Plugin/Api_Key.php), [line 300](Plugin/Api_Key.php#L300-L308)

### `cfprop_setup_completed`

*Run additional tasks if the setup is marked as completed.*


**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Plugin/Setup.php](Plugin/Setup.php), [line 562](Plugin/Setup.php#L562-L567)

### `cfprop_map_enqueue_cluster_assets`

*Enqueue the scripts and styles to group several markers on a map.*

Used by Connector for Propstack Pro, which shows several objects on maps. Without them, all markers
are shown on their own.

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$this->get_provider()` |  | 

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Maps.php](Propstack/Maps.php), [line 720](Propstack/Maps.php#L720-L729)

### `cfprop_import_object_after`

*Run additional tasks after any import of objects.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$instance` | `\ConnectorForPropstack\Propstack\Import_Base` | The import object.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Import_Base.php](Propstack/Import_Base.php), [line 1618](Propstack/Import_Base.php#L1618-L1625)

### `cfprop_file_imported`

*Run additional tasks after a file has been imported.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$attachment_id` | `int` | The attachment ID.
`$id` | `int` | The Propstack file ID.
`$file_data` | `array<string,mixed>` | The file data from Propstack.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Files.php](Propstack/Files.php), [line 612](Propstack/Files.php#L612-L620)

### `cfprop_files_deleted`

*Run additional tasks after all files for objects have been deleted.*


Source: [app/Propstack/Files.php](Propstack/Files.php), [line 1027](Propstack/Files.php#L1027-L1030)

### `cfprop_files_for_object_imported_via_ajax`

*Run additional tasks after the files has been imported during the object import via AJAX.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$post_id` | `int` | The post-ID of the object (optional).

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Files.php](Propstack/Files.php), [line 1588](Propstack/Files.php#L1588-L1594)

### `cfprop_import_object_set_status`

*Set the new state for the setup.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$new_state_text` | `string` | The new status.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Files.php](Propstack/Files.php), [line 1661](Propstack/Files.php#L1661-L1667)

### `cfprop_file_is_assigned`

*Run additional tasks after a file has been assigned to an object.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$attachment_id` |  | 
`$file` | `array<string,mixed>` | The file data from Propstack API.
`$immo_object_obj` | `\ConnectorForPropstack\Propstack\ImmoObject` | The immo object.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Files.php](Propstack/Files.php), [line 1678](Propstack/Files.php#L1678-L1686)

### `cfprop_files_before_import`

*Run additional tasks before the files are imported during object import.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$files_to_import` | `array<int,array<string,mixed>>` | The list of files.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Files.php](Propstack/Files.php), [line 1748](Propstack/Files.php#L1748-L1754)

### `cfprop_import_object_before_start`

*Run additional tasks before starting the import of objects.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$process_handler` | `\ConnectorForPropstack\Plugin\ProcessHandler` | The process handler.
`$instance` | `\ConnectorForPropstack\Propstack\Import_Base` | The import object.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Imports/v2/Objects.php](Propstack/Imports/v2/Objects.php), [line 159](Propstack/Imports/v2/Objects.php#L159-L166)

### `cfprop_import_object`

*Run additional tasks for a single language-specific object import.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$object` | `array<string,mixed>` | The object data from API.
`$post_id` | `int` | The post-ID of the object.
`$language_code` | `string` | The used language.
`$is_new_object` | `bool` | Marker for new objects.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Imports/v2/Objects.php](Propstack/Imports/v2/Objects.php), [line 662](Propstack/Imports/v2/Objects.php#L662-L672)

### `cfprop_import_language`

*Run additional tasks for importing objects in a given language.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`(string) $language_code` |  | 

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Imports/v2/Objects.php](Propstack/Imports/v2/Objects.php), [line 851](Propstack/Imports/v2/Objects.php#L851-L858)

### `cfprop_import_object_errors`

*Run additional tasks if any error occurred during import of objects.*

…

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$instance` |  | 

Source: [app/Propstack/Imports/v2/Objects.php](Propstack/Imports/v2/Objects.php), [line 871](Propstack/Imports/v2/Objects.php#L871-L875)

### `cfprop_import_object_empty`

*Run additional tasks if the import did not deliver any object.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$instance` | `\ConnectorForPropstack\Propstack\Imports\v2\Objects` | The import object.

**Changelog**

Version | Description
------- | -----------
`1.1.0` | Available since 1.1.0.

Source: [app/Propstack/Imports/v2/Objects.php](Propstack/Imports/v2/Objects.php), [line 880](Propstack/Imports/v2/Objects.php#L880-L887)

### `cfprop_import_object_success`

*Run additional tasks after successful import of objects.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$instance` | `\ConnectorForPropstack\Propstack\Imports\v2\Objects` | The import object.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Imports/v2/Objects.php](Propstack/Imports/v2/Objects.php), [line 892](Propstack/Imports/v2/Objects.php#L892-L899)

### `cfprop_import_object_after`

*Run additional tasks after any import of objects.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$instance` | `\ConnectorForPropstack\Propstack\Imports\v2\Objects` | The import object.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Imports/v2/Objects.php](Propstack/Imports/v2/Objects.php), [line 928](Propstack/Imports/v2/Objects.php#L928-L935)

### `cfprop_import_object_set_max_count`

*Run additional tasks after setting the max count.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$count` | `int` | The max count.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Imports/v2/Objects.php](Propstack/Imports/v2/Objects.php), [line 1186](Propstack/Imports/v2/Objects.php#L1186-L1192)

### `cfprop_import_object_set_count`

*Run additional tasks after setting the max count.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$count` | `int` | The max count.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Imports/v2/Objects.php](Propstack/Imports/v2/Objects.php), [line 1206](Propstack/Imports/v2/Objects.php#L1206-L1212)

### `cfprop_import_object_set_status`

*Run additional tasks after setting the new status.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$new_status` | `string` | The new status.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Imports/v2/Objects.php](Propstack/Imports/v2/Objects.php), [line 1226](Propstack/Imports/v2/Objects.php#L1226-L1232)

### `cfprop_import_object_before_start`

*Run additional tasks before starting the import of objects.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$process_handler` | `\ConnectorForPropstack\Plugin\ProcessHandler` | The process handler.
`$instance` | `\ConnectorForPropstack\Propstack\Imports\v1\Objects` | The import object.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Imports/v1/Objects.php](Propstack/Imports/v1/Objects.php), [line 147](Propstack/Imports/v1/Objects.php#L147-L154)

### `cfprop_import_object`

*Run additional tasks for a single language-specific object import.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$object` | `array<string,mixed>` | The object data from API.
`$post_id` | `int` | The post-ID of the object.
`$language_code` | `string` | The used language.
`$is_new_object` | `bool` | Marker for new objects.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Imports/v1/Objects.php](Propstack/Imports/v1/Objects.php), [line 656](Propstack/Imports/v1/Objects.php#L656-L666)

### `cfprop_import_language`

*Run additional tasks for importing objects in a given language.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`(string) $language_code` |  | 

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Imports/v1/Objects.php](Propstack/Imports/v1/Objects.php), [line 854](Propstack/Imports/v1/Objects.php#L854-L861)

### `cfprop_import_object_errors`

*Run additional tasks if any error occurred during import of objects.*

…

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$instance` |  | 

Source: [app/Propstack/Imports/v1/Objects.php](Propstack/Imports/v1/Objects.php), [line 874](Propstack/Imports/v1/Objects.php#L874-L878)

### `cfprop_import_object_empty`

*Run additional tasks if the import did not deliver any object.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$instance` | `\ConnectorForPropstack\Propstack\Imports\v1\Objects` | The import object.

**Changelog**

Version | Description
------- | -----------
`1.1.0` | Available since 1.1.0.

Source: [app/Propstack/Imports/v1/Objects.php](Propstack/Imports/v1/Objects.php), [line 883](Propstack/Imports/v1/Objects.php#L883-L890)

### `cfprop_import_object_success`

*Run additional tasks after successful import of objects.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$instance` | `\ConnectorForPropstack\Propstack\Imports\v1\Objects` | The import object.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Imports/v1/Objects.php](Propstack/Imports/v1/Objects.php), [line 895](Propstack/Imports/v1/Objects.php#L895-L902)

### `cfprop_import_object_after`

*Run additional tasks after any import of objects.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$instance` | `\ConnectorForPropstack\Propstack\Imports\v1\Objects` | The import object.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Imports/v1/Objects.php](Propstack/Imports/v1/Objects.php), [line 931](Propstack/Imports/v1/Objects.php#L931-L938)

### `cfprop_import_object_set_max_count`

*Run additional tasks after setting the max count.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$count` | `int` | The max count.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Imports/v1/Objects.php](Propstack/Imports/v1/Objects.php), [line 1036](Propstack/Imports/v1/Objects.php#L1036-L1042)

### `cfprop_import_object_set_count`

*Run additional tasks after setting the max count.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$count` | `int` | The max count.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Imports/v1/Objects.php](Propstack/Imports/v1/Objects.php), [line 1056](Propstack/Imports/v1/Objects.php#L1056-L1062)

### `cfprop_import_object_set_status`

*Run additional tasks after setting the new status.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$new_status` | `string` | The new status.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Imports/v1/Objects.php](Propstack/Imports/v1/Objects.php), [line 1076](Propstack/Imports/v1/Objects.php#L1076-L1082)

### `cfprop_get_template_before`

*Run custom actions before the output of the archive listing.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$attributes` | `array` | List of attributes.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Widgets/Object_Data.php](Propstack/Widgets/Object_Data.php), [line 143](Propstack/Widgets/Object_Data.php#L143-L149)

### `cfprop_get_template_before`

*Run custom actions before the output of the archive listing.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$attributes` | `array` | List of attributes.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Widgets/Broker_Field.php](Propstack/Widgets/Broker_Field.php), [line 126](Propstack/Widgets/Broker_Field.php#L126-L132)

### `cfprop_get_template_before`

*Run custom actions before the output of the archive listing.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$attributes` | `array` | List of attributes.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Widgets/Description.php](Propstack/Widgets/Description.php), [line 109](Propstack/Widgets/Description.php#L109-L115)

### `cfprop_get_template_before`

*Run custom actions before the output of the archive listing.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$attributes` | `array` | List of attributes.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Widgets/Single.php](Propstack/Widgets/Single.php), [line 117](Propstack/Widgets/Single.php#L117-L123)

### `cfprop_get_template_before`

*This action is documented in app/Propstack/Widgets/Archive.php*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$attributes` |  | 

Source: [app/Propstack/Widgets/Map.php](Propstack/Widgets/Map.php), [line 363](Propstack/Widgets/Map.php#L363-L364)

### `cfprop_get_template_before`

*Run custom actions before the output of the archive listing.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$attributes` | `array` | List of attributes.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Widgets/Archive.php](Propstack/Widgets/Archive.php), [line 215](Propstack/Widgets/Archive.php#L215-L221)

### `cfprop_get_template_before`

*This action is documented in app/Propstack/Widgets/Archive.php*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$attributes` |  | 

Source: [app/Propstack/Widgets/Similar_Objects.php](Propstack/Widgets/Similar_Objects.php), [line 136](Propstack/Widgets/Similar_Objects.php#L136-L137)

### `cfprop_get_template_before`

*Run custom actions before the output of the widget.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$attributes` | `array` | List of attributes.

**Changelog**

Version | Description
------- | -----------
`2.0.0` | Available since 2.0.0.

Source: [app/Propstack/Widgets/Inquiry_Button.php](Propstack/Widgets/Inquiry_Button.php), [line 333](Propstack/Widgets/Inquiry_Button.php#L333-L339)

### `cfprop_get_template_before`

*Run custom actions before the output of the archive listing.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$attributes` | `array` | List of attributes.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Widgets/Filter.php](Propstack/Widgets/Filter.php), [line 133](Propstack/Widgets/Filter.php#L133-L139)

### `cfprop_get_template_before`

*Run custom actions before the output of the archive listing.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$attributes` | `array` | List of attributes.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Widgets/Field.php](Propstack/Widgets/Field.php), [line 124](Propstack/Widgets/Field.php#L124-L130)

### `cfprop_get_template_before`

*Run custom actions before the output of the archive listing.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$attributes` | `array` | List of attributes.

**Changelog**

Version | Description
------- | -----------
`2.0.0` | Available since 2.0.0.

Source: [app/Propstack/Widgets/Energy_Scale.php](Propstack/Widgets/Energy_Scale.php), [line 107](Propstack/Widgets/Energy_Scale.php#L107-L113)

### `cfprop_object_image_in_metabox`

*Run additional tasks after an image of the object in its edit view (e.g. to show its tags).*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$image_id` | `int` | The attachment ID of the image.
`$post` | `\WP_Post` | The object.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/FieldCategories/Images.php](Propstack/FieldCategories/Images.php), [line 112](Propstack/FieldCategories/Images.php#L112-L119)

### `cfprop_queue_before_processing`

*Run additional tasks before the queue is processed.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`count($queue)` |  | 

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Queue.php](Propstack/Queue.php), [line 471](Propstack/Queue.php#L471-L477)

### `cfprop_file_is_assigned`

*Run additional tasks after a file has been assigned to an object.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$attachment_id` |  | 
`$file` | `array<string,mixed>` | The file data from Propstack API.
`$immo_object` |  | 

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Queue.php](Propstack/Queue.php), [line 575](Propstack/Queue.php#L575-L583)

### `cfprop_queue_processing`

*Run additional tasks after the queue has processed one entry.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`1` |  | 
`$attachment_id` |  | 

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Queue.php](Propstack/Queue.php), [line 598](Propstack/Queue.php#L598-L605)

### `cfprop_queue_after_processing`

*Run additional tasks after the queue has been processed.*


**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Queue.php](Propstack/Queue.php), [line 612](Propstack/Queue.php#L612-L617)

### `cfprop_import_object_field`

*Run additional tasks for a single field on an object during the import of them.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$field` | `\ConnectorForPropstack\Propstack\Field_Base` | The field.
`$value` | `mixed` | The value.
`$post_id` | `int` | The post-ID of the object.
`$object_type_object` | `\ConnectorForPropstack\Propstack\Taxonomies\ObjectTypes\Object_Type_Base` | The object type.
`$immo_object` | `array<string,mixed>` | The data from API.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Fields.php](Propstack/Fields.php), [line 948](Propstack/Fields.php#L948-L958)

### `cfprop_import_object_fields`

*Run additional tasks for fields on an object during the import of them.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$fields` | `array<int,\ConnectorForPropstack\Propstack\Field_Base>` | The list of fields.
`$post_id` | `int` | The post-ID of the object.
`$object_type_object` | `\ConnectorForPropstack\Propstack\Taxonomies\ObjectTypes\Object_Type_Base` | The object type.
`$immo_object` | `array<string,mixed>` | The data from API.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Fields.php](Propstack/Fields.php), [line 961](Propstack/Fields.php#L961-L970)

### `cfprop_object_field_metabox`

*Run additional tasks during the view of a single field in a metabox in the backend.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$post` | `\WP_Post` | The post.
`$field` | `\ConnectorForPropstack\Propstack\Field_Base` | The field.
`$value` | `mixed` | The value.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Field_Category_Base.php](Propstack/Field_Category_Base.php), [line 127](Propstack/Field_Category_Base.php#L127-L135)

### `cfprop_restriction_value_changed`

*Run tasks if one restriction setting has been changed.*


**Changelog**

Version | Description
------- | -----------
`1.0.0` | Availability 1.0.0.

Source: [app/Propstack/ImmoObjects.php](Propstack/ImmoObjects.php), [line 2637](Propstack/ImmoObjects.php#L2637-L2642)

## Filters

### `cfprop_is_block_theme`

*Filter whether this theme is a block theme (true) or not (false).*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$resulting_value` | `bool` | The resulting value.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/PageBuilder/Gutenberg.php](PageBuilder/Gutenberg.php), [line 125](PageBuilder/Gutenberg.php#L125-L131)

### `cfprop_gutenberg_blocks`

*Filter the list of available Gutenberg blocks.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$list` | `array<int,string>` | List of blocks.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/PageBuilder/Gutenberg.php](PageBuilder/Gutenberg.php), [line 154](PageBuilder/Gutenberg.php#L154-L160)

### `cfprop_gutenberg_template_elements`

*Filter the blocks, which could be used in block templates.*

E.g. used by Connector for Propstack Pro to add its own blocks.

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$elements` | `array<int,array<string,mixed>>` | List of blocks.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/PageBuilder/Gutenberg/Template_Adapter.php](PageBuilder/Gutenberg/Template_Adapter.php), [line 194](PageBuilder/Gutenberg/Template_Adapter.php#L194-L202)

### `cfprop_gutenberg_template_block_errors`

*Filter the errors after the check of a block in a block template.*

E.g. used by Connector for Propstack Pro to check the attributes of its own blocks.

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$errors` | `array<int,string>` | List of errors.
`$block_name` | `string` | The name of the block.
`$attributes` | `array<string,mixed>` | The attributes of the block.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/PageBuilder/Gutenberg/Template_Adapter.php](PageBuilder/Gutenberg/Template_Adapter.php), [line 684](PageBuilder/Gutenberg/Template_Adapter.php#L684-L694)

### `cfprop_block_help_url`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`Helper::get_plugin_support_url()` |  | 

Source: [app/PageBuilder/Gutenberg/Blocks_Basis.php](PageBuilder/Gutenberg/Blocks_Basis.php), [line 124](PageBuilder/Gutenberg/Blocks_Basis.php#L124-L124)

### `cfprop_gutenberg_block_{$name}_attributes`

*Filter the attributes for a Block.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$single_attributes` | `array<string,mixed>` | The settings as an array.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0

Source: [app/PageBuilder/Gutenberg/Blocks_Basis.php](PageBuilder/Gutenberg/Blocks_Basis.php), [line 147](PageBuilder/Gutenberg/Blocks_Basis.php#L147-L154)

### `cfprop_gutenberg_block_{$name}_path`

*Filter the path of a Block.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$path` | `string` | The absolute path to the block.json.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0

Source: [app/PageBuilder/Gutenberg/Blocks_Basis.php](PageBuilder/Gutenberg/Blocks_Basis.php), [line 165](PageBuilder/Gutenberg/Blocks_Basis.php#L165-L172)

### `cfprop_block_patterns`

*Filter the block patterns of this plugin.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$patterns` | `array<string,array<string,mixed>>` | List of patterns (name => settings for register_block_pattern()).

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/PageBuilder/Gutenberg/Patterns.php](PageBuilder/Gutenberg/Patterns.php), [line 128](PageBuilder/Gutenberg/Patterns.php#L128-L134)

### `cfprop_block_templates`

*Filter the list of available block templates.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$templates` | `array<string,array<string,string>>` | The list of templates.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/PageBuilder/Gutenberg/Templates.php](PageBuilder/Gutenberg/Templates.php), [line 222](PageBuilder/Gutenberg/Templates.php#L222-L229)

### `cfprop_pagebuilder`

*Filter the possible page builders.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$list` | `string[]` | List of the handler.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/PageBuilder/Page_Builders.php](PageBuilder/Page_Builders.php), [line 61](PageBuilder/Page_Builders.php#L61-L68)

### `cfprop_settings_moved_tabs`

*Filter the list of tabs in the settings, which have been moved to another place.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$moved_tabs` | `array<string,array<int,string>>` | The moved tabs (old name => array with new tab and sub-tab).

**Changelog**

Version | Description
------- | -----------
`3.2.0` | Available since 3.2.0.

Source: [app/Plugin/Settings.php](Plugin/Settings.php), [line 201](Plugin/Settings.php#L201-L208)

### `cfprop_archive_slug`

*Change the archive slug.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$slug` | `string` | The archive slug.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since first release.

Source: [app/Plugin/Helper.php](Plugin/Helper.php), [line 137](Plugin/Helper.php#L137-L144)

### `cfprop_single_slug`

*Change the single slug.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$slug` |  | 

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since first release.

Source: [app/Plugin/Helper.php](Plugin/Helper.php), [line 158](Plugin/Helper.php#L158-L165)

### `cfprop_file_version`

*Filter the used file version (for JS- and CSS-files, which get enqueued).*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$plugin_version` | `string` | The plugin-version.
`$filepath` | `string` | The absolute path to the requested file.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Plugin/Helper.php](Plugin/Helper.php), [line 234](Plugin/Helper.php#L234-L242)

### `cfprop_current_url`

*Filter the resulting current URL.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$page_url` | `string` | The resulting current URL.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Plugin/Helper.php](Plugin/Helper.php), [line 489](Plugin/Helper.php#L489-L495)

### `cfprop_hide_pro_hints`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$false` |  | 

Source: [app/Plugin/Helper.php](Plugin/Helper.php), [line 615](Plugin/Helper.php#L615-L615)

### `cfprop_process_lock_timeout`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$hour` |  | 
`$option_name` |  | 

Source: [app/Plugin/Helper.php](Plugin/Helper.php), [line 706](Plugin/Helper.php#L706-L706)

### `cfprop_log_table_filter`

*Filter the list before output.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$list` | `array<string,string>` | List of filter.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Plugin/Log_Table.php](Plugin/Log_Table.php), [line 308](Plugin/Log_Table.php#L308-L314)

### `cfprop_status_list`

*Filter the list of possible states in the log table.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$list` |  | 

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Plugin/Log_Table.php](Plugin/Log_Table.php), [line 349](Plugin/Log_Table.php#L349-L354)

### `cfprop_schedule_interval`

*Filter the interval to a single schedule.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$interval` | `string` | The interval.
`$instance` | `\ConnectorForPropstack\Plugin\Schedules_Base` | The schedule-object.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Plugin/Schedules_Base.php](Plugin/Schedules_Base.php), [line 94](Plugin/Schedules_Base.php#L94-L101)

### `cfprop_schedule_enabling`

*Filter whether to activate this schedule.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$false` | `bool` | True if this object should NOT be enabled.
`$instance` | `\ConnectorForPropstack\Plugin\Schedules_Base` | Actual object.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Plugin/Schedules_Base.php](Plugin/Schedules_Base.php), [line 232](Plugin/Schedules_Base.php#L232-L242)

### `cfprop_log_without_debug`

*Filter whether a log entry should be written when debug mode is disabled.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$should_log` | `bool` | Whether the entry should be logged.
`$category` | `string` | The log entry category.
`$state` | `string` | The log entry state.
`$log` | `string` | The log message.
`$md5` | `string` | The unique marker.

**Changelog**

Version | Description
------- | -----------
`1.1.0` | Available since 1.1.0

Source: [app/Plugin/Log.php](Plugin/Log.php), [line 111](Plugin/Log.php#L111-L122)

### `cfprop_log_with_debug`

*Filter whether a log entry should be written when debug mode is enabled.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$should_log` | `bool` | Whether the entry should be logged.
`$category` | `string` | The log entry category.
`$state` | `string` | The log entry state.
`$log` | `string` | The log message.
`$md5` | `string` | The unique marker.

**Changelog**

Version | Description
------- | -----------
`1.1.0` | Available since 1.1.0.

Source: [app/Plugin/Log.php](Plugin/Log.php), [line 141](Plugin/Log.php#L141-L152)

### `cfprop_log_categories`

*Filter the list of possible log categories.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$list` | `array<string,string>` | List of categories.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Plugin/Log.php](Plugin/Log.php), [line 243](Plugin/Log.php#L243-L250)

### `cfprop_log_limit`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$limit` |  | 

Source: [app/Plugin/Log.php](Plugin/Log.php), [line 289](Plugin/Log.php#L289-L289)

### `cfprop_log_category`

*Filter the used category.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$category` | `string` | The category to use.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Plugin/Log.php](Plugin/Log.php), [line 350](Plugin/Log.php#L350-L356)

### `cfprop_log_errors`

*Filter for errors.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$errors` | `int` | Should be 1 to filter only for errors.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Plugin/Log.php](Plugin/Log.php), [line 361](Plugin/Log.php#L361-L367)

### `cfprop_templates_archive`

*Filter the list of available templates for archive listings.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$templates` | `array<string,string>` | List of templates (filename => label).

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Plugin/Templates.php](Plugin/Templates.php), [line 90](Plugin/Templates.php#L90-L97)

### `cfprop_set_template_directory`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$directory` |  | 

Source: [app/Plugin/Templates.php](Plugin/Templates.php), [line 134](Plugin/Templates.php#L134-L134)

### `cfprop_set_template_directory`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$directory` |  | 

Source: [app/Plugin/Templates.php](Plugin/Templates.php), [line 184](Plugin/Templates.php#L184-L184)

### `cfprop_load_single_template`

*Decide whether to use our own template (false) or not (true).*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$false` | `bool` | Return true if our own single template should not be used.
`$single_template` | `string` | The single template, which will be used instead.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Plugin/Templates.php](Plugin/Templates.php), [line 400](Plugin/Templates.php#L400-L409)

### `cfprop_load_archive_template`

*Decide whether to use our own archive template (false) or not (true).*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$false` | `bool` | Return true if our own archive template should not be used.
`$archive_template` | `string` | The archive template, which will be used instead.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Plugin/Templates.php](Plugin/Templates.php), [line 451](Plugin/Templates.php#L451-L460)

### `cfprop_extend_post_kses_globally`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$extend_post_kses` |  | 

Source: [app/Plugin/Templates.php](Plugin/Templates.php), [line 512](Plugin/Templates.php#L512-L512)

### `cfprop_add_kses_filter`

*Prevent filtering the HTML code via kses.*

We need this only for the filter-form.

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$false` | `bool` | False if the filter should be run.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Plugin/Templates.php](Plugin/Templates.php), [line 517](Plugin/Templates.php#L517-L526)

### `cfprop_allowed_filter_html`

*Filter the allowed HTML for the output of the filter form.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$allowed_tags` | `array<string,mixed>` | List of allowed tags and their attributes.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Plugin/Templates.php](Plugin/Templates.php), [line 626](Plugin/Templates.php#L626-L632)

### `cfprop_intervals`

*Filter the list of possible intervals.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$list` | `array<int,string>` | List of our interval objects.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Plugin/Intervals.php](Plugin/Intervals.php), [line 78](Plugin/Intervals.php#L78-L84)

### `cfprop_uninstall_time_limit`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`20` |  | 

Source: [app/Plugin/Uninstaller.php](Plugin/Uninstaller.php), [line 141](Plugin/Uninstaller.php#L141-L141)

### `cfprop_uninstall_steps`

*Filter the steps to delete the entries of this plugin during its uninstallation or its reset.*

Each step deletes the posts of one post type (optional only with a given meta key) one by
one via its callback, until the time limit of the request is reached. The steps run in the
order of their priority.

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$steps` | `array<string,array{label: string, post_type: string, meta_key: string, priority: int, callback: callable}>` | The steps.

**Changelog**

Version | Description
------- | -----------
`4.0.0` | Available since 4.0.0.

Source: [app/Plugin/Uninstaller.php](Plugin/Uninstaller.php), [line 195](Plugin/Uninstaller.php#L195-L206)

### `cfprop_supported_languages`

*Return the supported languages.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$languages` | `string[]` | List of supported languages.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Plugin/Languages.php](Plugin/Languages.php), [line 94](Plugin/Languages.php#L94-L101)

### `cfprop_fallback_language`

*Filter the fallback language.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$fallback_language` |  | 

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Plugin/Languages.php](Plugin/Languages.php), [line 185](Plugin/Languages.php#L185-L192)

### `cfprop_current_language`

*Filter the resulting language.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$wp_language` | `string` | The language-name (e.g., "en").

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Plugin/Languages.php](Plugin/Languages.php), [line 263](Plugin/Languages.php#L263-L270)

### `cfprop_language_mappings`

*Filter the possible mapping languages.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$mapping_languages` | `array` | List of language mappings.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Plugin/Languages.php](Plugin/Languages.php), [line 283](Plugin/Languages.php#L283-L290)

### `cfprop_language_mappings`

*Filter the possible mapping languages.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$mapping_languages` | `array` | List of language mappings.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Plugin/Languages.php](Plugin/Languages.php), [line 311](Plugin/Languages.php#L311-L318)

### `cfprop_hide_intro`

*Hide intro via hook.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$false` | `bool` | Return true to hide the intro.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0

Source: [app/Plugin/Intro.php](Plugin/Intro.php), [line 76](Plugin/Intro.php#L76-L84)

### `cfprop_objects_with_db_tables`

*Add additional objects for this plugin, which use custom tables.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$objects` | `array<int,string>` | List of objects.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Plugin/Init.php](Plugin/Init.php), [line 134](Plugin/Init.php#L134-L140)

### `cfprop_objects_with_db_tables`

*Add additional objects for this plugin, which use custom tables.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$objects` | `array<int,string>` | List of objects.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Plugin/Init.php](Plugin/Init.php), [line 180](Plugin/Init.php#L180-L186)

### `cfprop_schedule_our_events`

*Filter the list of our own events, e.g., to check if all which are enabled in setting are active.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$our_events` | `array<string,array<string,mixed>>` | List of our own events in WP-cron.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Plugin/Schedules.php](Plugin/Schedules.php), [line 132](Plugin/Schedules.php#L132-L139)

### `cfprop_disable_cron_check`

*Disable the additional cron check.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$false` | `bool` | True if the check should be disabled.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Plugin/Schedules.php](Plugin/Schedules.php), [line 157](Plugin/Schedules.php#L157-L165)

### `cfprop_schedules`

*Add custom schedule-objects to use.*

They must be objects based on \ConnectorForPropstack\Plugin\Schedules_Base.

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$list_of_schedules` | `array<int,string>` | List of additional schedules.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Plugin/Schedules.php](Plugin/Schedules.php), [line 280](Plugin/Schedules.php#L280-L289)

### `cfprop_users_for_settings_query`

*Filter the query to get the users for the settings (e.g., the author of imported objects).*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$query` | `array<string,mixed>` | The query for get_users().

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Plugin/Users.php](Plugin/Users.php), [line 161](Plugin/Users.php#L161-L167)

### `cfprop_log_export_filename`

*Filter the filename for CSV-download.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$filename` | `string` | The generated filename for CSV-download.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Plugin/Admin/Admin.php](Plugin/Admin/Admin.php), [line 205](Plugin/Admin/Admin.php#L205-L212)

### `cfprop_hide_pro_hints`

*Hide the additional buttons for reviews or pro-version.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$false` | `bool` | Set true to hide the buttons.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0

Source: [app/Plugin/Admin/Admin.php](Plugin/Admin/Admin.php), [line 331](Plugin/Admin/Admin.php#L331-L340)

### `cfprop_process_values_max_age`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$max_age` |  | 

Source: [app/Plugin/ProcessHandler.php](Plugin/ProcessHandler.php), [line 218](Plugin/ProcessHandler.php#L218-L218)

### `cfprop_run_compatibility_checks`

*Filter whether the compatibility-checks should be run (false) or not (true)*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$false` | `bool` | True to prevent compatibility-checks.

**Changelog**

Version | Description
------- | -----------
`1.0.5` | Available since 1.0.5.

Source: [app/Plugin/Compatibilities.php](Plugin/Compatibilities.php), [line 89](Plugin/Compatibilities.php#L89-L98)

### `cfprop_compatibility_checks_interval`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$interval` |  | 

Source: [app/Plugin/Compatibilities.php](Plugin/Compatibilities.php), [line 120](Plugin/Compatibilities.php#L120-L120)

### `cfprop_compatibility_checks`

*Filter the list of compatibilities.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$list` | `string[]` | List of compatibility-checks.

**Changelog**

Version | Description
------- | -----------
`1.0.5` | Available since 1.0.5.

Source: [app/Plugin/Compatibilities.php](Plugin/Compatibilities.php), [line 214](Plugin/Compatibilities.php#L214-L221)

### `cfprop_setup_is_completed`

*Filter the setup complete marker.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$completed` | `bool` | True if setup has been completed.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Plugin/Setup.php](Plugin/Setup.php), [line 156](Plugin/Setup.php#L156-L162)

### `cfprop_setup`

*Filter the configured setup for this plugin.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$setup` | `array<int,array<string,mixed>>` | The setup-configuration.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Plugin/Setup.php](Plugin/Setup.php), [line 235](Plugin/Setup.php#L235-L242)

### `cfprop_transient_title`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`Helper::get_plugin_name()` |  | 

Source: [app/Plugin/Setup.php](Plugin/Setup.php), [line 252](Plugin/Setup.php#L252-L252)

### `cfprop_setup_config`

*Filter the setup configuration.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$config` | `array<string,array<int,mixed>\|string>` | List of configuration for the setup.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Plugin/Setup.php](Plugin/Setup.php), [line 308](Plugin/Setup.php#L308-L314)

### `cfprop_setup_process_completed_text`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$completed_text` |  | 
`$config_name` |  | 

Source: [app/Plugin/Setup.php](Plugin/Setup.php), [line 541](Plugin/Setup.php#L541-L541)

### `cfprop_setup_import_limit`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$limit` |  | 

Source: [app/Plugin/Setup.php](Plugin/Setup.php), [line 695](Plugin/Setup.php#L695-L695)

### `cfprop_countries`

*Filter the list of countries with their 3-letter code, their 2-letter code and their English name.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$countries` | `array<string,array<int,string>>` | The list of countries.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Plugin/Countries.php](Plugin/Countries.php), [line 279](Plugin/Countries.php#L279-L285)

### `cfprop_queue_fields`

*Filter the list of fields for the Propstack queue.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$fields` | `array<string,array<string,mixed>>` | The list of fields.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/PostTypes/Queue.php](Propstack/PostTypes/Queue.php), [line 267](Propstack/PostTypes/Queue.php#L267-L274)

### `cfprop_object_prevent_meta_box_remove`

*Prevent removing of all meta-boxes in the edit view of objects.*

Caution: the boxes will not be able to be saved.

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$false` | `bool` | Set true to prevent removing of each meta-box.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/PostTypes/ImmoObject.php](Propstack/PostTypes/ImmoObject.php), [line 587](Propstack/PostTypes/ImmoObject.php#L587-L598)

### `cfprop_object_do_not_hide_meta_box`

*Decide if we should not remove the support for this meta-box.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$false` | `bool` | Return true to ignore this box.
`$box` | `array` | Settings of the meta-box.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/PostTypes/ImmoObject.php](Propstack/PostTypes/ImmoObject.php), [line 613](Propstack/PostTypes/ImmoObject.php#L613-L623)

### `cfprop_map_providers`

*Filter the list of supported map services.*

A new map service needs its own handling in the JavaScript of the maps (see js/map.js).
The entry "none" (no maps) is always added after this filter.

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$providers` | `array<string,string>` | List of map services (internal name => label).

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Maps.php](Propstack/Maps.php), [line 315](Propstack/Maps.php#L315-L324)

### `cfprop_map_enabled`

*Filter whether maps are enabled.*

Return false to hide all maps, e.g. on single pages. Maps without a chosen map service
could not be enabled with this filter.

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`true` |  | 

**Changelog**

Version | Description
------- | -----------
`4.0.0` | Available since 4.0.0.

Source: [app/Propstack/Maps.php](Propstack/Maps.php), [line 349](Propstack/Maps.php#L349-L358)

### `cfprop_map_requires_consent`

*Filter whether maps are loaded only after the consent of the visitor.*

Return false if a consent tool blocks the map service on its own.

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$requires_consent` | `bool` | True if the visitor has to agree first.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Maps.php](Propstack/Maps.php), [line 457](Propstack/Maps.php#L457-L465)

### `cfprop_map_location`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$location` |  | 
`$immo_object` |  | 

Source: [app/Propstack/Maps.php](Propstack/Maps.php), [line 610](Propstack/Maps.php#L610-L610)

### `cfprop_map_config`

*Filter the configuration of the map service for the JavaScript of the maps.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$config` | `array<string,mixed>` | The configuration.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Maps.php](Propstack/Maps.php), [line 667](Propstack/Maps.php#L667-L673)

### `cfprop_knowledge_center_entry_text`

*Filter the text of a knowledge center entry.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$text` | `string` | The text.
`$this` |  | 

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/KnowledgeCenter_Base.php](Propstack/KnowledgeCenter_Base.php), [line 150](Propstack/KnowledgeCenter_Base.php#L150-L157)

### `cfprop_widgets`

*Filter the list of available widgets.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$widgets` | `array<int,string>` | List of widgets.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Widgets.php](Propstack/Widgets.php), [line 90](Propstack/Widgets.php#L90-L96)

### `cfprop_import_object_languages`

*This filter is documented in app/Propstack/Imports/v1/Objects.php*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$languages` |  | 

Source: [app/Propstack/Import_Base.php](Propstack/Import_Base.php), [line 164](Propstack/Import_Base.php#L164-L165)

### `cfprop_import_prevented_hint`

*Filter the hint where the reasons for objects which have not been imported can be found.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$hint` | `string` | The hint, HTML is allowed.
`$prevented` | `int` | The amount of objects which have not been imported.

**Changelog**

Version | Description
------- | -----------
`2.0.1` | Available since 2.0.1.

Source: [app/Propstack/Import_Base.php](Propstack/Import_Base.php), [line 699](Propstack/Import_Base.php#L699-L707)

### `cfprop_import_chunk_lock_ttl`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$ttl` |  | 

Source: [app/Propstack/Import_Base.php](Propstack/Import_Base.php), [line 936](Propstack/Import_Base.php#L936-L936)

### `cfprop_import_chunk_lock_ttl`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$ttl` |  | 

Source: [app/Propstack/Import_Base.php](Propstack/Import_Base.php), [line 1039](Propstack/Import_Base.php#L1039-L1039)

### `cfprop_register_post_type`

*Filter the post-types.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$post_types` | `array<int,string>` | List of post-types.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Post_Types.php](Propstack/Post_Types.php), [line 95](Propstack/Post_Types.php#L95-L102)

### `cfprop_prevent_file_import`

*Filter whether a given file should not be imported.*

This is checked before the file is searched in the media library: a file which has been
imported before and is now prevented (e.g. as it is marked as private in Propstack) must
not be assigned to the object anymore, so it is removed by the cleanup of the import.

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$false` | `bool` | Return true to prevent the import.
`$file_data` | `array<string,mixed>` | The file data from Propstack.
`$id` | `int` | The file ID.
`$url` | `string` | The URL to use for import.
`$filename` | `string` | The file name.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Files.php](Propstack/Files.php), [line 485](Propstack/Files.php#L485-L501)

### `cfprop_file_import_array`

*Filter the query to upload a file in the media library.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$array` | `array<string,mixed>` | The parameter to use.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Files.php](Propstack/Files.php), [line 543](Propstack/Files.php#L543-L549)

### `cfprop_file_import_post_array`

*Filter the post-query to upload a file in the media library.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$post_array` |  | 

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Files.php](Propstack/Files.php), [line 555](Propstack/Files.php#L555-L561)

### `cfprop_files_import_lock_ttl`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$ttl` |  | 

Source: [app/Propstack/Files.php](Propstack/Files.php), [line 725](Propstack/Files.php#L725-L725)

### `cfprop_file_download_timeout`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$timeout` |  | 
`$url` |  | 

Source: [app/Propstack/Files.php](Propstack/Files.php), [line 761](Propstack/Files.php#L761-L761)

### `cfprop_max_file_size`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$max_size` |  | 
`$url` |  | 

Source: [app/Propstack/Files.php](Propstack/Files.php), [line 771](Propstack/Files.php#L771-L771)

### `cfprop_allowed_file_hosts`

*Filter the list of hosts from which files may be downloaded.*

An empty list allows any public host. Subdomains of listed hosts are allowed, too.

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$allowed_hosts` | `array<int,string>` | The list of allowed hosts.
`$url` | `string` | The URL to check.

**Changelog**

Version | Description
------- | -----------
`2.0.0` | Available since 2.0.0.

Source: [app/Propstack/Files.php](Propstack/Files.php), [line 860](Propstack/Files.php#L860-L869)

### `cfprop_files_query`

*Filter the query to get the list of files we imported from Propstack.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$query` | `array` | The query array.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Files.php](Propstack/Files.php), [line 1160](Propstack/Files.php#L1160-L1166)

### `cfprop_files_import_limit`

*Filter the limit of files to import during object import.*

Hint: since 3.0.0 the list contains the files of the actual block of the list only.

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$limit` | `int` | The limit.
`is_array($block) ? $block : array()` |  | 

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Files.php](Propstack/Files.php), [line 1469](Propstack/Files.php#L1469-L1478)

### `cfprop_files_import_block_size`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$block_size` |  | 

Source: [app/Propstack/Files.php](Propstack/Files.php), [line 1766](Propstack/Files.php#L1766-L1766)

### `cfprop_files_import_takeover_time`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$time` |  | 

Source: [app/Propstack/Files.php](Propstack/Files.php), [line 1873](Propstack/Files.php#L1873-L1873)

### `cfprop_prevent_file_import`

*Filter whether a given file should not be imported.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$false` | `bool` | Return true to prevent the import.
`$file_data` | `array<string,mixed>` | The file data from Propstack.
`$file_id` |  | 
`$url` | `string` | The URL to use for import.
`$filename` | `string` | The file name.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Files.php](Propstack/Files.php), [line 2096](Propstack/Files.php#L2096-L2108)

### `cfprop_prevent_file_import_reasons`

*Filter the reasons why the import of a file is prevented.*

Use this to add the reason for an own check on the filter "cfprop_prevent_file_import".

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$reasons` | `array<int,string>` | The reasons, each as a complete sentence.
`$file_data` | `array<string,mixed>` | The file data from Propstack.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Files.php](Propstack/Files.php), [line 2138](Propstack/Files.php#L2138-L2148)

### `cfprop_show_frontend_hints`

*Filter whether the hints for administrators should be shown in the frontend.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$true` | `bool` | True to show the hints.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Frontend_Hints.php](Propstack/Frontend_Hints.php), [line 116](Propstack/Frontend_Hints.php#L116-L122)

### `cfprop_frontend_template_info`

*Filter the information about the template which is used for the actual view of objects.*

Used e.g. by page builders, which provide their own templates for objects.

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$info` | `array<string,string>` | The information: "label" describes the used template, "edit_url" is the URL to edit it.
`$type` | `string` | The view type ("single" or "archive").

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Frontend_Hints.php](Propstack/Frontend_Hints.php), [line 166](Propstack/Frontend_Hints.php#L166-L175)

### `cfprop_knowledge_center_show_objects_hints`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$hints` |  | 
`$environment` |  | 

Source: [app/Propstack/KnowledgeCenter/ShowObjects.php](Propstack/KnowledgeCenter/ShowObjects.php), [line 119](Propstack/KnowledgeCenter/ShowObjects.php#L119-L119)

### `cfprop_knowledge_center_edit_view_hints`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$hints` |  | 
`$environment` |  | 

Source: [app/Propstack/KnowledgeCenter/EditView.php](Propstack/KnowledgeCenter/EditView.php), [line 115](Propstack/KnowledgeCenter/EditView.php#L115-L115)

### `cfprop_schedule_import_time_budget`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$time_budget` |  | 

Source: [app/Propstack/Schedules/Objects.php](Propstack/Schedules/Objects.php), [line 191](Propstack/Schedules/Objects.php#L191-L191)

### `cfprop_filters`

*Filter the list of available immo object filters.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$list` | `array<int,string>` | List of filters.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Filters.php](Propstack/Filters.php), [line 439](Propstack/Filters.php#L439-L445)

### `cfprop_filter_types`

*Filter the list of available immo object filter types.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$list` | `array<int,string>` | List of filter types.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Filters.php](Propstack/Filters.php), [line 491](Propstack/Filters.php#L491-L497)

### `cfprop_taxonomy_{$taxonomy_slug}`

*Filter the settings for this taxonomy.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$taxonomy_array` | `array<string,mixed>` | The taxonomy settings.
`$taxonomy_slug` | `string` | The slug of the taxonomy.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Taxonomy.php](Propstack/Taxonomy.php), [line 114](Propstack/Taxonomy.php#L114-L121)

### `cfprop_rest_taxonomy_fields`

*Filter the available details-templates for REST API.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$fields` | `array<int,array<string,mixed>>` | The fields.
`$instance` | `\ConnectorForPropstack\Propstack\Taxonomy` | The taxonomy object.
`$request` | `\WP_REST_Request` | The REST API request object.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0

Source: [app/Propstack/Taxonomy.php](Propstack/Taxonomy.php), [line 292](Propstack/Taxonomy.php#L292-L301)

### `cfprop_taxonomy_terms_query`

*Filter the query for terms on a single taxonomy.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$query` | `array<string,mixed>` | The query.
`$instance` | `\ConnectorForPropstack\Propstack\Taxonomy` | The taxonomy object.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Taxonomy.php](Propstack/Taxonomy.php), [line 456](Propstack/Taxonomy.php#L456-L463)

### `cfprop_taxonomy_terms_query`

*Filter the query to delete terms of one taxonomy.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$query` | `array<string,mixed>` | The query parameter.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Taxonomy.php](Propstack/Taxonomy.php), [line 558](Propstack/Taxonomy.php#L558-L564)

### `cfprop_knowledge_center_entries`

*Filter the list of available knowledge center entries.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$fields` | `array<int,string>` | List of field categories.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/KnowledgeCenter.php](Propstack/KnowledgeCenter.php), [line 107](Propstack/KnowledgeCenter.php#L107-L113)

### `cfprop_knowledge_center_entry_visible`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$visible` |  | 
`$entry` |  | 
`$screen_name` |  | 

Source: [app/Propstack/KnowledgeCenter.php](Propstack/KnowledgeCenter.php), [line 186](Propstack/KnowledgeCenter.php#L186-L186)

### `cfprop_show_help`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$allowed` |  | 
`$screen` |  | 

Source: [app/Propstack/KnowledgeCenter.php](Propstack/KnowledgeCenter.php), [line 276](Propstack/KnowledgeCenter.php#L276-L276)

### `cfprop_help_tabs`

*Filter the list of help tabs with its contents.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$list` | `array<string,mixed>` | List of help tabs.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/KnowledgeCenter.php](Propstack/KnowledgeCenter.php), [line 305](Propstack/KnowledgeCenter.php#L305-L311)

### `cfprop_help_sidebar_content`

*Filter the sidebar content.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$sidebar_content` | `string` | The content.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/KnowledgeCenter.php](Propstack/KnowledgeCenter.php), [line 325](Propstack/KnowledgeCenter.php#L325-L331)

### `cfprop_knowledge_center_groups`

*Filter the groups of the knowledge center entries. Each group is shown as one tab in the help.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$groups` | `array<string,string>` | List of groups (internal name => title).

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/KnowledgeCenter.php](Propstack/KnowledgeCenter.php), [line 373](Propstack/KnowledgeCenter.php#L373-L379)

### `cfprop_field_categories`

*Filter the list of available field categories.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$categories` | `array<int,string>` | List of field categories.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/FieldCategories.php](Propstack/FieldCategories.php), [line 84](Propstack/FieldCategories.php#L84-L90)

### `cfprop_field_categories`

*Filter the list of available field category types.*

Hint: this hook has been used for field categories and field category types in the past.
It is still used here for backward compatibility. Entries which are not field category types
are ignored. Use "cfprop_field_category_types" instead.

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$category_types` | `array<int,string>` | List of field category types.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/FieldCategories.php](Propstack/FieldCategories.php), [line 172](Propstack/FieldCategories.php#L172-L182)

### `cfprop_field_category_types`

*Filter the list of available field category types.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$category_types` | `array<int,string>` | List of field category types.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/FieldCategories.php](Propstack/FieldCategories.php), [line 184](Propstack/FieldCategories.php#L184-L190)

### `cfprop_template_names`

*Filter the list of allowed template names for the archive and single widgets.*

Each name is used to run the action "cfprop_template_<name>".

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$list` | `array<int,string>` | List of template names.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Templates.php](Propstack/Templates.php), [line 190](Propstack/Templates.php#L190-L198)

### `cfprop_object_import_limit`

*Filter the limit of objects to import per request.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$limit` | `int` | The limit.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Imports/v2/Objects.php](Propstack/Imports/v2/Objects.php), [line 207](Propstack/Imports/v2/Objects.php#L207-L213)

### `cfprop_object_import_block_size`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$block_size` |  | 

Source: [app/Propstack/Imports/v2/Objects.php](Propstack/Imports/v2/Objects.php), [line 242](Propstack/Imports/v2/Objects.php#L242-L242)

### `cfprop_object_import_response`

*Filter the response data from Propstack.*

Hint: this filter now receives a single page instead of all objects.

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$page_objects` | `array<int,mixed>` | The objects of this page.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Imports/v2/Objects.php](Propstack/Imports/v2/Objects.php), [line 259](Propstack/Imports/v2/Objects.php#L259-L267)

### `cfprop_prevent_import_of_object`

*Process a single chunk of the import of objects.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`false` |  | 
`$object` |  | 

Source: [app/Propstack/Imports/v2/Objects.php](Propstack/Imports/v2/Objects.php), [line 101](Propstack/Imports/v2/Objects.php#L101-L279)

### `cfprop_object_import_time_budget`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$time_budget` |  | 

Source: [app/Propstack/Imports/v2/Objects.php](Propstack/Imports/v2/Objects.php), [line 407](Propstack/Imports/v2/Objects.php#L407-L407)

### `cfprop_force_delete_obsolete_object`

*Filter whether an obsolete object is deleted permanently.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`true` |  | 
`$post_id` | `int` | The post-ID of the object.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Imports/v2/Objects.php](Propstack/Imports/v2/Objects.php), [line 434](Propstack/Imports/v2/Objects.php#L434-L441)

### `cfprop_object_import_time_budget`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$time_budget` |  | 

Source: [app/Propstack/Imports/v2/Objects.php](Propstack/Imports/v2/Objects.php), [line 510](Propstack/Imports/v2/Objects.php#L510-L510)

### `cfprop_prevent_import_of_object`

*Prevent import of this object under custom conditions.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$prevent_import` | `bool` | True to prevent the import.
`$object` | `array` | The object data from API.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Imports/v2/Objects.php](Propstack/Imports/v2/Objects.php), [line 573](Propstack/Imports/v2/Objects.php#L573-L583)

### `cfprop_new_object_query`

*Filter the query to add a new object during import.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$query` | `array<string,mixed>` | The query.
`$object` | `array<string,mixed>` | The object data from API.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Imports/v2/Objects.php](Propstack/Imports/v2/Objects.php), [line 626](Propstack/Imports/v2/Objects.php#L626-L634)

### `cfprop_import_max_cleanup_ratio`

*Filter the max. ratio of existing objects which could be removed by the cleanup after an import.*

If more objects would be removed, the cleanup is skipped as a safeguard against incomplete
data from the API. Use 1 to allow the removal of all objects.
The default value comes from the setting "Max. percentage of objects to delete".

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$max_ratio` | `float` | The ratio between 0 and 1.
`$obsolete_count` | `int` | The amount of objects which would be removed.
`$existing_count` | `int` | The amount of existing objects.

**Changelog**

Version | Description
------- | -----------
`2.0.0` | Available since 2.0.0.

Source: [app/Propstack/Imports/v2/Objects.php](Propstack/Imports/v2/Objects.php), [line 808](Propstack/Imports/v2/Objects.php#L808-L820)

### `cfprop_api_v2_prepared_object`

*Filter a single object from Propstack API v2 after it has been prepared for the import.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$immo_object` | `array<string,mixed>` | The object data.
`$language_code` | `string` | The used language.

**Changelog**

Version | Description
------- | -----------
`2.0.1` | Available since 2.0.1.

Source: [app/Propstack/Imports/v2/Objects.php](Propstack/Imports/v2/Objects.php), [line 981](Propstack/Imports/v2/Objects.php#L981-L988)

### `cfprop_api_object_url`

*Filter the URL of the API to import objects from Propstack.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$url` | `string` | The URL.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Imports/v2/Objects.php](Propstack/Imports/v2/Objects.php), [line 1126](Propstack/Imports/v2/Objects.php#L1126-L1132)

### `cfprop_import_per_page`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$max_per_value` |  | 

Source: [app/Propstack/Imports/v2/Objects.php](Propstack/Imports/v2/Objects.php), [line 1253](Propstack/Imports/v2/Objects.php#L1253-L1253)

### `cfprop_import_max_pages`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$max_pages` |  | 

Source: [app/Propstack/Imports/v2/Objects.php](Propstack/Imports/v2/Objects.php), [line 1262](Propstack/Imports/v2/Objects.php#L1262-L1262)

### `cfprop_api_v2_options`

*Filter the options of object fields from Propstack API v2.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$options` | `array<string,mixed>` | The options: the name of the field in the API => list of codes with their texts.
`$language_code` | `string` | The used language.

**Changelog**

Version | Description
------- | -----------
`2.0.1` | Available since 2.0.1.

Source: [app/Propstack/Imports/v2/Options.php](Propstack/Imports/v2/Options.php), [line 103](Propstack/Imports/v2/Options.php#L103-L110)

### `cfprop_api_v2_untranslated_fields`

*Filter the names of the fields in the API v2 whose codes must not be replaced by their texts.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$fields` | `array<int,string>` | The names of the fields in the API.

**Changelog**

Version | Description
------- | -----------
`2.0.1` | Available since 2.0.1.

Source: [app/Propstack/Imports/v2/Options.php](Propstack/Imports/v2/Options.php), [line 171](Propstack/Imports/v2/Options.php#L171-L177)

### `cfprop_api_object_options_url`

*Filter the URL of the API to get the options of object fields from Propstack.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$url` | `string` | The URL.

**Changelog**

Version | Description
------- | -----------
`2.0.1` | Available since 2.0.1.

Source: [app/Propstack/Imports/v2/Options.php](Propstack/Imports/v2/Options.php), [line 352](Propstack/Imports/v2/Options.php#L352-L358)

### `cfprop_api_v2_brokers`

*Filter the brokers from Propstack API v2.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$brokers` | `array<int,array<string,mixed>>` | The brokers, indexed by their ID.

**Changelog**

Version | Description
------- | -----------
`2.0.1` | Available since 2.0.1.

Source: [app/Propstack/Imports/v2/Brokers.php](Propstack/Imports/v2/Brokers.php), [line 188](Propstack/Imports/v2/Brokers.php#L188-L194)

### `cfprop_api_v2_broker_url`

*Filter the URL of the API to get the brokers from Propstack via API v2.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$url` | `string` | The URL.

**Changelog**

Version | Description
------- | -----------
`2.0.1` | Available since 2.0.1.

Source: [app/Propstack/Imports/v2/Brokers.php](Propstack/Imports/v2/Brokers.php), [line 256](Propstack/Imports/v2/Brokers.php#L256-L262)

### `cfprop_import_object_states_languages`

*Filter the languages to import object states from Propstack.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$languages` | `array<string,int>` | The languages to import.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Imports/v2/States.php](Propstack/Imports/v2/States.php), [line 93](Propstack/Imports/v2/States.php#L93-L99)

### `cfprop_api_object_states_url`

*Filter the URL of the API to import object states from Propstack.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$url` | `string` | The URL.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Imports/v2/States.php](Propstack/Imports/v2/States.php), [line 278](Propstack/Imports/v2/States.php#L278-L284)

### `cfprop_import_object_languages`

*Filter the languages to import object states from Propstack.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$languages` | `array<string,int>` | The languages to import.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Imports/v1/Objects.php](Propstack/Imports/v1/Objects.php), [line 128](Propstack/Imports/v1/Objects.php#L128-L134)

### `cfprop_object_import_limit`

*Filter the limit of objects to import per request.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$limit` | `int` | The limit.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Imports/v1/Objects.php](Propstack/Imports/v1/Objects.php), [line 189](Propstack/Imports/v1/Objects.php#L189-L195)

### `cfprop_object_import_block_size`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$block_size` |  | 

Source: [app/Propstack/Imports/v1/Objects.php](Propstack/Imports/v1/Objects.php), [line 224](Propstack/Imports/v1/Objects.php#L224-L224)

### `cfprop_object_import_response`

*Filter the response data from Propstack.*

Hint: this filter now receives a single page instead of all objects.

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$page_objects` | `array<int,mixed>` | The objects of this page.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Imports/v1/Objects.php](Propstack/Imports/v1/Objects.php), [line 243](Propstack/Imports/v1/Objects.php#L243-L251)

### `cfprop_prevent_import_of_object`

*Process a single chunk of the import of objects.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`false` |  | 
`$object` |  | 

Source: [app/Propstack/Imports/v1/Objects.php](Propstack/Imports/v1/Objects.php), [line 74](Propstack/Imports/v1/Objects.php#L74-L260)

### `cfprop_object_import_time_budget`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$time_budget` |  | 

Source: [app/Propstack/Imports/v1/Objects.php](Propstack/Imports/v1/Objects.php), [line 398](Propstack/Imports/v1/Objects.php#L398-L398)

### `cfprop_force_delete_obsolete_object`

*Filter whether an obsolete object is deleted permanently.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`true` |  | 
`$post_id` | `int` | The post-ID of the object.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Imports/v1/Objects.php](Propstack/Imports/v1/Objects.php), [line 425](Propstack/Imports/v1/Objects.php#L425-L432)

### `cfprop_object_import_time_budget`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$time_budget` |  | 

Source: [app/Propstack/Imports/v1/Objects.php](Propstack/Imports/v1/Objects.php), [line 502](Propstack/Imports/v1/Objects.php#L502-L502)

### `cfprop_prevent_import_of_object`

*Prevent import of this object under custom conditions.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$prevent_import` | `bool` | True to prevent the import.
`$object` | `array` | The object data from API.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Imports/v1/Objects.php](Propstack/Imports/v1/Objects.php), [line 565](Propstack/Imports/v1/Objects.php#L565-L575)

### `cfprop_new_object_query`

*Filter the query to add a new object during import.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$query` | `array<string,mixed>` | The query.
`$object` | `array<string,mixed>` | The object data from API.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Imports/v1/Objects.php](Propstack/Imports/v1/Objects.php), [line 618](Propstack/Imports/v1/Objects.php#L618-L626)

### `cfprop_import_max_cleanup_ratio`

*Filter the max. ratio of existing objects which could be removed by the cleanup after an import.*

If more objects would be removed, the cleanup is skipped as a safeguard against incomplete
data from the API. Use 1 to allow the removal of all objects.
The default value comes from the setting "Max. percentage of objects to delete".

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$max_ratio` | `float` | The ratio between 0 and 1.
`$obsolete_count` | `int` | The amount of objects which would be removed.
`$existing_count` | `int` | The amount of existing objects.

**Changelog**

Version | Description
------- | -----------
`2.0.0` | Available since 2.0.0.

Source: [app/Propstack/Imports/v1/Objects.php](Propstack/Imports/v1/Objects.php), [line 811](Propstack/Imports/v1/Objects.php#L811-L823)

### `cfprop_api_object_url`

*Filter the URL of the API to import objects from Propstack.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$url` | `string` | The URL.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Imports/v1/Objects.php](Propstack/Imports/v1/Objects.php), [line 976](Propstack/Imports/v1/Objects.php#L976-L982)

### `cfprop_import_per_page`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$max_per_value` |  | 

Source: [app/Propstack/Imports/v1/Objects.php](Propstack/Imports/v1/Objects.php), [line 1103](Propstack/Imports/v1/Objects.php#L1103-L1103)

### `cfprop_import_max_pages`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$max_pages` |  | 

Source: [app/Propstack/Imports/v1/Objects.php](Propstack/Imports/v1/Objects.php), [line 1112](Propstack/Imports/v1/Objects.php#L1112-L1112)

### `cfprop_media_object_info`

*Filter the information about the object of an image in the media library.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$html` | `string` | The HTML output.
`$immo_object` | `\ConnectorForPropstack\Propstack\ImmoObject` | The object.
`$attachment` | `\WP_Post` | The attachment.

**Changelog**

Version | Description
------- | -----------
`2.0.0` | Available since 2.0.0.

Source: [app/Propstack/MediaLibrary.php](Propstack/MediaLibrary.php), [line 437](Propstack/MediaLibrary.php#L437-L445)

### `cfprop_energy_efficiency_clases`

*Filter the allowed energy efficiency classes.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$allowed_classes` | `array<int,string>` | List of allowed classes.

**Changelog**

Version | Description
------- | -----------
`2.0.0` | Available since 2.0.0.

Source: [app/Propstack/Energy_Efficiency_Classes.php](Propstack/Energy_Efficiency_Classes.php), [line 66](Propstack/Energy_Efficiency_Classes.php#L66-L72)

### `cfprop_template_ability_adapters`

*Filter the list of adapters, which make templates of page builders accessible for abilities.*

Each entry must be an object based on \ConnectorForPropstack\Propstack\Template_Adapter_Base.

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$adapters` | `array<int,\ConnectorForPropstack\Propstack\Template_Adapter_Base>` | List of adapters.

**Changelog**

Version | Description
------- | -----------
`2.0.0` | Available since 2.0.0.

Source: [app/Propstack/Template_Abilities.php](Propstack/Template_Abilities.php), [line 80](Propstack/Template_Abilities.php#L80-L88)

### `cfprop_object_data_widget_fields`

*Filter the fields for the object data widget.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$fields` | `array<int,array<string,mixed>>` | The fields for the object data widget.
`$attributes` | `array<string,mixed>` | The attributes for the object data widget.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Widgets/Object_Data.php](Propstack/Widgets/Object_Data.php), [line 122](Propstack/Widgets/Object_Data.php#L122-L129)

### `cfprop_object_data_widget_attributes`

*Filter the attributes for the object data widget.*

Hint: until 2.0.x this filter was also used for the list of fields, use "cfprop_object_data_widget_fields" for them.

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$attributes` | `array<string,mixed>` | The attributes for the object data widget.

Source: [app/Propstack/Widgets/Object_Data.php](Propstack/Widgets/Object_Data.php), [line 131](Propstack/Widgets/Object_Data.php#L131-L138)

### `cfprop_widget_single_attributes`

*Filter the attributes for the single widget.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$attributes` | `array<string,mixed>` | The attributes for the single widget.

Source: [app/Propstack/Widgets/Single.php](Propstack/Widgets/Single.php), [line 92](Propstack/Widgets/Single.php#L92-L97)

### `cfprop_single_default_templates`

*Filter the default list of template parts for the single view of an object.*

Each name is used for the action "cfprop_template_<name>". The list is only used if the widget,
block or shortcode does not set its own list via the attribute "templates".

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$templates` | `array<int,string>` | List of template parts in their order.
`$attributes` | `array<string,mixed>` | The attributes of the single widget.

**Changelog**

Version | Description
------- | -----------
`4.0.0` | Available since 4.0.0.

Source: [app/Propstack/Widgets/Single.php](Propstack/Widgets/Single.php), [line 155](Propstack/Widgets/Single.php#L155-L165)

### `cfprop_widget_map_sources`

*Filter the sources of the locations, which could be shown on the map widget.*

Connector for Propstack Pro adds "list" for all objects of the list (with the active filters).

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$sources` | `array<string,string>` | List of sources (internal name => label).

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Widgets/Map.php](Propstack/Widgets/Map.php), [line 78](Propstack/Widgets/Map.php#L78-L86)

### `cfprop_widget_map_content_settings`

*Filter the content settings of the map widget, which are used in each page builder.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$settings` | `array<string,array<string,mixed>>` | List of settings.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Widgets/Map.php](Propstack/Widgets/Map.php), [line 137](Propstack/Widgets/Map.php#L137-L143)

### `cfprop_widget_map_output`

*Filter the output of the map widget (also if it is empty).*

Used by Connector for Propstack Pro, e.g. to update a map with the objects of the list via AJAX.

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$this->get_output($attributes)` |  | 
`$attributes` | `array<string,mixed>` | The attributes of the map widget.
`$this->get_source($attributes)` |  | 

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Widgets/Map.php](Propstack/Widgets/Map.php), [line 262](Propstack/Widgets/Map.php#L262-L272)

### `cfprop_widget_map_points`

*Filter the points (locations of objects), which are shown on the map widget.*

Never add the exact location of objects with hidden address.

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$points` | `array<int,array<string,mixed>>` | List of points with lat, lng, approximate, title, url and image.
`$attributes` | `array<string,mixed>` | The attributes of the widget.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Widgets/Map.php](Propstack/Widgets/Map.php), [line 300](Propstack/Widgets/Map.php#L300-L309)

### `cfprop_widget_map_attributes`

*Filter the attributes for the map widget.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$attributes` | `array<string,mixed>` | The attributes for the map widget.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Widgets/Map.php](Propstack/Widgets/Map.php), [line 350](Propstack/Widgets/Map.php#L350-L356)

### `cfprop_widget_map_show_admin_hint`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`true` |  | 
`$attributes` |  | 

Source: [app/Propstack/Widgets/Map.php](Propstack/Widgets/Map.php), [line 398](Propstack/Widgets/Map.php#L398-L398)

### `cfprop_widget_map_max_objects`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$max` |  | 

Source: [app/Propstack/Widgets/Map.php](Propstack/Widgets/Map.php), [line 460](Propstack/Widgets/Map.php#L460-L460)

### `cfprop_archive_query_params`

*This filter is documented in app/Propstack/Widgets/Archive.php*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$query_params` |  | 
`$attributes` |  | 

Source: [app/Propstack/Widgets/Map.php](Propstack/Widgets/Map.php), [line 467](Propstack/Widgets/Map.php#L467-L468)

### `cfprop_archive_posts_per_page`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$posts_per_page` |  | 

Source: [app/Propstack/Widgets/Archive.php](Propstack/Widgets/Archive.php), [line 88](Propstack/Widgets/Archive.php#L88-L88)

### `cfprop_archive_query_params`

*Filter the archive query params, e.g., to filter the list.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$query_params` | `array<string,mixed>` | The additional query parameters for "WP_Query".
`$attributes` | `array<string,mixed>` | The attributes.

Source: [app/Propstack/Widgets/Archive.php](Propstack/Widgets/Archive.php), [line 107](Propstack/Widgets/Archive.php#L107-L113)

### `cfprop_widget_archive_output`

*Filter the output of the archive widget.*

Used by Connector for Propstack Pro, e.g. to wrap the list so it could be updated via AJAX.

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$content` | `string` | The output (sorting, list and pagination).
`$attributes` | `array<string,mixed>` | The attributes of the archive widget, incl. the query ("query").

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Widgets/Archive.php](Propstack/Widgets/Archive.php), [line 140](Propstack/Widgets/Archive.php#L140-L149)

### `cfprop_widget_archive_attributes`

*Filter the attributes for the archive widget.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$attributes` | `array<string,mixed>` | The attributes for the archive widget.

Source: [app/Propstack/Widgets/Archive.php](Propstack/Widgets/Archive.php), [line 202](Propstack/Widgets/Archive.php#L202-L207)

### `cfprop_archive_default_templates`

*Filter the default list of template parts for each object in the list of objects.*

Each name is used for the action "cfprop_template_<name>". The list is only used if the widget,
block or shortcode does not set its own list via the attribute "templates".

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$templates` | `array<int,string>` | List of template parts in their order.
`$attributes` | `array<string,mixed>` | The attributes of the archive widget.

**Changelog**

Version | Description
------- | -----------
`4.0.0` | Available since 4.0.0.

Source: [app/Propstack/Widgets/Archive.php](Propstack/Widgets/Archive.php), [line 267](Propstack/Widgets/Archive.php#L267-L277)

### `cfprop_archive_show_sorting`

*Filter whether the selection for the sorting is shown above the list of objects.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$show` | `bool` | True to show it (if the sorting is enabled and useful for the list).
`$attributes` | `array<string,mixed>` | The attributes of the archive widget.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Widgets/Archive.php](Propstack/Widgets/Archive.php), [line 295](Propstack/Widgets/Archive.php#L295-L302)

### `cfprop_archive_sorting_classes`

*Filter the CSS classes for the selection of the sorting above the list of objects.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`'cfprop-sorting-' . $position` |  | 
`$attributes` | `array<string,mixed>` | The attributes of the archive widget.

**Changelog**

Version | Description
------- | -----------
`4.0.0` | Available since 4.0.0.

Source: [app/Propstack/Widgets/Archive.php](Propstack/Widgets/Archive.php), [line 319](Propstack/Widgets/Archive.php#L319-L326)

### `cfprop_widget_archive_params`

*Filter the params of the archive widget (for the shortcode description).*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$params` | `array<string,array<string,mixed>>` | The params.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Widgets/Archive.php](Propstack/Widgets/Archive.php), [line 346](Propstack/Widgets/Archive.php#L346-L353)

### `cfprop_gallery_images`

*Filter the images of an object, which are shown in the gallery.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$images` | `array<int\|string,\WP_Post>` | The images.
`$immo_object` | `\ConnectorForPropstack\Propstack\ImmoObject` | The object.
`$attributes` | `array<string,mixed>` | Attributes to configure the rendering.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Widgets/Gallery.php](Propstack/Widgets/Gallery.php), [line 150](Propstack/Widgets/Gallery.php#L150-L158)

### `cfprop_similar_objects_settings`

*Filter the settings to find similar objects. The maximum number of objects could not be changed.*

Used by Connector for Propstack Pro to use the settings of the widget.

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$settings` | `array<string,mixed>` | The settings, see Similar_Objects::get_default_settings().
`$attributes` | `array<string,mixed>` | The attributes of the widget.

**Changelog**

Version | Description
------- | -----------
`4.0.0` | Available since 4.0.0.

Source: [app/Propstack/Widgets/Similar_Objects.php](Propstack/Widgets/Similar_Objects.php), [line 88](Propstack/Widgets/Similar_Objects.php#L88-L97)

### `cfprop_similar_objects_texts`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$texts` |  | 
`$attributes` |  | 

Source: [app/Propstack/Widgets/Similar_Objects.php](Propstack/Widgets/Similar_Objects.php), [line 110](Propstack/Widgets/Similar_Objects.php#L110-L110)

### `cfprop_similar_objects_query_params`

*This filter is documented in app/Propstack/Similar_Objects.php*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$query_params` |  | 
`$immo_object` |  | 

Source: [app/Propstack/Widgets/Similar_Objects.php](Propstack/Widgets/Similar_Objects.php), [line 164](Propstack/Widgets/Similar_Objects.php#L164-L165)

### `cfprop_widget_similar_objects_params`

*Filter the params of the widget for similar objects (for the shortcode description).*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$params` | `array<string,array<string,mixed>>` | The params.

**Changelog**

Version | Description
------- | -----------
`4.0.0` | Available since 4.0.0.

Source: [app/Propstack/Widgets/Similar_Objects.php](Propstack/Widgets/Similar_Objects.php), [line 194](Propstack/Widgets/Similar_Objects.php#L194-L200)

### `cfprop_widget_inquiry_button_content_settings`

*Filter the content settings of the inquiry button widget, which are used in each page builder.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$settings` | `array<string,array<string,mixed>>` | List of settings.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Widgets/Inquiry_Button.php](Propstack/Widgets/Inquiry_Button.php), [line 78](Propstack/Widgets/Inquiry_Button.php#L78-L84)

### `cfprop_widget_inquiry_button_style_settings`

*Filter the style settings of the inquiry button widget, which are used in each page builder.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$settings` | `array<string,array<string,mixed>>` | List of settings.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Widgets/Inquiry_Button.php](Propstack/Widgets/Inquiry_Button.php), [line 229](Propstack/Widgets/Inquiry_Button.php#L229-L235)

### `cfprop_inquiry_button_target`

*Filter the target of the inquiry button.*

The type is one of "custom", "broker_email", "broker_phone", "admin_email" or "none".

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$target` | `array{url: string, label: string, type: string}` | The target with URL, label and type.
`$immo_object` | `\ConnectorForPropstack\Propstack\ImmoObject` | The immo object.
`$attributes` | `array<string,mixed>` | The attributes of the widget.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Widgets/Inquiry_Button.php](Propstack/Widgets/Inquiry_Button.php), [line 636](Propstack/Widgets/Inquiry_Button.php#L636-L646)

### `cfprop_widget_filter_select_attributes`

*Filter the attributes for the select filter widget.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$attributes` | `array<string,mixed>` | The attributes for the archive widget.

Source: [app/Propstack/Widgets/Filter.php](Propstack/Widgets/Filter.php), [line 115](Propstack/Widgets/Filter.php#L115-L120)

### `cfprop_widget_filter_params`

*Filter the params of the filter widget (for the shortcode description).*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$params` | `array<string,array<string,mixed>>` | The params.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Widgets/Filter.php](Propstack/Widgets/Filter.php), [line 171](Propstack/Widgets/Filter.php#L171-L178)

### `cfprop_queue_query`

*Filter the query to get the next entries for the processing of the queue.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$query` |  | 

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Queue.php](Propstack/Queue.php), [line 363](Propstack/Queue.php#L363-L368)

### `cfprop_queue_failed_entries_lifetime`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$days` |  | 

Source: [app/Propstack/Queue.php](Propstack/Queue.php), [line 720](Propstack/Queue.php#L720-L720)

### `cfprop_queue_max_attempts`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$max_attempts` |  | 

Source: [app/Propstack/Queue.php](Propstack/Queue.php), [line 1011](Propstack/Queue.php#L1011-L1011)

### `cfprop_prevent_file_import`

*Filter whether a given file should not be imported.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$false` | `bool` | Return true to prevent the import.
`$file` |  | 
`absint($file['id'] ?? 0)` |  | 
`$url` | `string` | The URL to use for import.
`!empty($file['name']) && is_scalar($file['name']) ? (string) $file['name'] : Files::get_instance()->get_file_name_from_url($url)` |  | 

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Queue.php](Propstack/Queue.php), [line 1055](Propstack/Queue.php#L1055-L1067)

### `cfprop_object_types`

*Filter the list of available object types.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$object_types` | `array<int,string>` | List of object types.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Taxonomies/ObjectType.php](Propstack/Taxonomies/ObjectType.php), [line 96](Propstack/Taxonomies/ObjectType.php#L96-L102)

### `cfprop_object_typ_default_terms`

*Filter the default terms of object types.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$terms` | `array<int,mixed>` | List of terms.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Taxonomies/ObjectType.php](Propstack/Taxonomies/ObjectType.php), [line 255](Propstack/Taxonomies/ObjectType.php#L255-L261)

### `cfprop_taxonomy_terms_query`

*Filter the query for terms on a single taxonomy.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$query` | `array<string,mixed>` | The query.
`$instance` | `\ConnectorForPropstack\Propstack\Taxonomy` | The taxonomy object.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Taxonomies/ObjectType.php](Propstack/Taxonomies/ObjectType.php), [line 277](Propstack/Taxonomies/ObjectType.php#L277-L284)

### `cfprop_object_type_fields`

*Filter the list of files in this object type.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$fields` | `array<int,\ConnectorForPropstack\Propstack\Field_Base>` | List of fields.
`$instance` | `\ConnectorForPropstack\Propstack\Taxonomies\ObjectTypes\Object_Type_Base` | The object type object.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Taxonomies/ObjectTypes/Apartment.php](Propstack/Taxonomies/ObjectTypes/Apartment.php), [line 489](Propstack/Taxonomies/ObjectTypes/Apartment.php#L489-L496)

### `cfprop_object_type_default_disabled_fields`

*Filter the list of files in this object type.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$fields` | `array<int,\ConnectorForPropstack\Propstack\Field_Base>` | List of fields.
`$instance` | `\ConnectorForPropstack\Propstack\Taxonomies\ObjectTypes\Object_Type_Base` | The object type object.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Taxonomies/ObjectTypes/Apartment.php](Propstack/Taxonomies/ObjectTypes/Apartment.php), [line 512](Propstack/Taxonomies/ObjectTypes/Apartment.php#L512-L519)

### `cfprop_object_type_fields`

*Filter the list of files in this object type.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$fields` | `array<int,\ConnectorForPropstack\Propstack\Field_Base>` | List of fields.
`$instance` | `\ConnectorForPropstack\Propstack\Taxonomies\ObjectTypes\Object_Type_Base` | The object type object.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Taxonomies/ObjectTypes/Garage.php](Propstack/Taxonomies/ObjectTypes/Garage.php), [line 411](Propstack/Taxonomies/ObjectTypes/Garage.php#L411-L419)

### `cfprop_object_type_default_disabled_fields`

*Filter the list of files in this object type.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$fields` | `array<int,\ConnectorForPropstack\Propstack\Field_Base>` | List of fields.
`$instance` | `\ConnectorForPropstack\Propstack\Taxonomies\ObjectTypes\Object_Type_Base` | The object type object.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Taxonomies/ObjectTypes/Garage.php](Propstack/Taxonomies/ObjectTypes/Garage.php), [line 433](Propstack/Taxonomies/ObjectTypes/Garage.php#L433-L440)

### `cfprop_object_type_fields`

*Filter the list of files in this object type.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$fields` | `array<int,\ConnectorForPropstack\Propstack\Field_Base>` | List of fields.
`$instance` | `\ConnectorForPropstack\Propstack\Taxonomies\ObjectTypes\Object_Type_Base` | The object type object.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Taxonomies/ObjectTypes/House.php](Propstack/Taxonomies/ObjectTypes/House.php), [line 459](Propstack/Taxonomies/ObjectTypes/House.php#L459-L466)

### `cfprop_object_type_default_disabled_fields`

*Filter the list of files in this object type.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$fields` | `array<int,\ConnectorForPropstack\Propstack\Field_Base>` | List of fields.
`$instance` | `\ConnectorForPropstack\Propstack\Taxonomies\ObjectTypes\Object_Type_Base` | The object type object.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Taxonomies/ObjectTypes/House.php](Propstack/Taxonomies/ObjectTypes/House.php), [line 480](Propstack/Taxonomies/ObjectTypes/House.php#L480-L487)

### `cfprop_category_default_terms`

*Filter the default terms of categories.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$terms` | `array<int,mixed>` | List of terms.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Taxonomies/Category.php](Propstack/Taxonomies/Category.php), [line 109](Propstack/Taxonomies/Category.php#L109-L115)

### `cfprop_property_type_default_terms`

*Filter the default terms of categories.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$terms` | `array<int,mixed>` | List of terms.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Taxonomies/PropertyType.php](Propstack/Taxonomies/PropertyType.php), [line 664](Propstack/Taxonomies/PropertyType.php#L664-L670)

### `cfprop_taxonomy_broker_fields`

*Filter the list of available broker fields.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$fields` | `array<int,\ConnectorForPropstack\Propstack\Field_Base>` | List of field categories.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Taxonomies/Broker.php](Propstack/Taxonomies/Broker.php), [line 134](Propstack/Taxonomies/Broker.php#L134-L140)

### `cfprop_marketing_type_default_terms`

*Filter the default terms of marketing types.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$terms` | `array<int,mixed>` | List of terms.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Taxonomies/MarketingType.php](Propstack/Taxonomies/MarketingType.php), [line 104](Propstack/Taxonomies/MarketingType.php#L104-L110)

### `cfprop_ability_import_time_budget`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$time_budget` |  | 

Source: [app/Propstack/Abilities.php](Propstack/Abilities.php), [line 918](Propstack/Abilities.php#L918-L918)

### `cfprop_ability_import_max_chunks`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$max_chunks` |  | 

Source: [app/Propstack/Abilities.php](Propstack/Abilities.php), [line 927](Propstack/Abilities.php#L927-L927)

### `cfprop_similar_objects_score`

*Filter the score of an object, which could be shown as similar object. The objects with the highest score are shown.*

The results are cached until the next change of an object or import, for one day at most.

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$score` | `float` | The score.
`$candidate_id` | `int` | The post-ID of the object, which could be shown.
`$immo_object` | `\ConnectorForPropstack\Propstack\ImmoObject` | The object, for which similar objects are requested.
`$settings` | `array<string,bool\|float>` | The settings.

**Changelog**

Version | Description
------- | -----------
`4.0.0` | Available since 4.0.0.

Source: [app/Propstack/Similar_Objects.php](Propstack/Similar_Objects.php), [line 221](Propstack/Similar_Objects.php#L221-L232)

### `cfprop_similar_objects_query_params`

*Filter the query for the objects, which could be shown as similar objects, and for the output of the chosen ones.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$query_params` | `array<string,mixed>` | The parameters for "WP_Query".
`$immo_object` | `\ConnectorForPropstack\Propstack\ImmoObject` | The object, for which similar objects are requested.

**Changelog**

Version | Description
------- | -----------
`4.0.0` | Available since 4.0.0.

Source: [app/Propstack/Similar_Objects.php](Propstack/Similar_Objects.php), [line 302](Propstack/Similar_Objects.php#L302-L309)

### `cfprop_custom_field_types`

*Filter the types of custom fields in Propstack with their labels.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$types` | `array<string,string>` | The types.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Custom_Fields.php](Propstack/Custom_Fields.php), [line 187](Propstack/Custom_Fields.php#L187-L193)

### `cfprop_custom_fields_output`

*Filter whether the output of custom fields in the frontend is supported.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$supported` | `bool` | True if the output is supported.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Custom_Fields.php](Propstack/Custom_Fields.php), [line 362](Propstack/Custom_Fields.php#L362-L370)

### `cfprop_custom_fields_load_definitions`

*Filter whether the definitions of custom fields (labels, types, units and options) are loaded from Propstack before each import.*

The API key needs the permission to read custom fields for this.

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$enabled` | `bool` | True to load them.
`$api_version` | `string` | The used API version ("v1" or "v2").

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Custom_Fields.php](Propstack/Custom_Fields.php), [line 575](Propstack/Custom_Fields.php#L575-L586)

### `cfprop_api_custom_fields_url`

*Filter the URL of the API to get the definitions of custom fields from Propstack.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$url` | `string` | The URL.
`$api_version` | `string` | The used API version ("v1" or "v2").

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Custom_Fields.php](Propstack/Custom_Fields.php), [line 736](Propstack/Custom_Fields.php#L736-L743)

### `cfprop_custom_field_definitions`

*Filter the definitions of custom fields loaded from Propstack.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$definitions` | `array<string,array<string,mixed>>` | The definitions.
`$api_version` | `string` | The used API version.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Custom_Fields.php](Propstack/Custom_Fields.php), [line 835](Propstack/Custom_Fields.php#L835-L842)

### `cfprop_custom_fields_import_values`

*Filter the values of the custom fields of an object during its import.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$result` | `array<string,mixed>` | The values: the meta key => the value.
`$immo_object` | `array<string,mixed>` | The object data from API.
`$post_id` | `int` | The post-ID of the object.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Custom_Fields.php](Propstack/Custom_Fields.php), [line 953](Propstack/Custom_Fields.php#L953-L961)

### `cfprop_custom_field_formatted_value`

*Filter the formatted value of a custom field.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$output` | `string` | The formatted value (HTML).
`$value` | `mixed` | The saved value.
`$definition` | `array<string,mixed>` | The definition of the custom field.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Custom_Fields.php](Propstack/Custom_Fields.php), [line 1441](Propstack/Custom_Fields.php#L1441-L1449)

### `cfprop_custom_field_link`

*Filter the link for a custom field, which contains a single URL.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`'<a href="' . esc_url($url) . '" target="_blank" rel="noopener">' . esc_html($url) . '</a>'` |  | 
`$url` | `string` | The URL.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Custom_Fields.php](Propstack/Custom_Fields.php), [line 1533](Propstack/Custom_Fields.php#L1533-L1540)

### `cfprop_queue_table_columns`

*Filter the columns for the queue table before output.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$columns` | `array<string,string>` | List of columns.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Tables/Queue.php](Propstack/Tables/Queue.php), [line 35](Propstack/Tables/Queue.php#L35-L41)

### `cfprop_queue_table_column_content`

*Filter the content of a single column for the queue table.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$content` | `string` | The content of the column.
`$column_name` | `string` | The name of the column.
`$item` | `\WP_Post` | The item object.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Tables/Queue.php](Propstack/Tables/Queue.php), [line 134](Propstack/Tables/Queue.php#L134-L143)

### `cfprop_queue_table_filter`

*Filter the list before output.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$list` | `array<string,string>` | List of filter.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Tables/Queue.php](Propstack/Tables/Queue.php), [line 256](Propstack/Tables/Queue.php#L256-L262)

### `cfprop_sorting_enabled`

*Filter whether the visitors could sort the list of objects.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$enabled` | `bool` | True if the sorting is enabled.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Sortings.php](Propstack/Sortings.php), [line 119](Propstack/Sortings.php#L119-L125)

### `cfprop_sorting_min_share`

*Filter the minimal share of objects in a list, which must have a value for a sorting to offer it.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$min_share` | `float` | The share between 0 and 1 (default 0.5 for the half of the objects).

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Sortings.php](Propstack/Sortings.php), [line 136](Propstack/Sortings.php#L136-L142)

### `cfprop_sorting_default_selectable`

*Filter whether the default sorting of the list of objects could be chosen.*

Used by Connector for Propstack Pro.

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$selectable` | `bool` | True if it could be chosen.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Sortings.php](Propstack/Sortings.php), [line 323](Propstack/Sortings.php#L323-L333)

### `cfprop_sortings`

*Filter the list of available sortings for the list of objects.*

Each entry must be the name of a class based on \ConnectorForPropstack\Propstack\Sorting_Base
with a static get_instance() method.

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$list` | `array<int,string>` | List of sortings.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Sortings.php](Propstack/Sortings.php), [line 413](Propstack/Sortings.php#L413-L422)

### `cfprop_sorting_default`

*Filter the default sorting of the list of objects (e.g. "price-asc"). An empty string uses the standard order.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`is_string($option) ? $option : ''` |  | 

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Sortings.php](Propstack/Sortings.php), [line 501](Propstack/Sortings.php#L501-L507)

### `cfprop_sorting_attributes`

*Filter the attributes for the output of the sorting.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$attributes` | `array<string,mixed>` | The attributes.
`$context` | `\ConnectorForPropstack\Propstack\Sorting_Context` | The objects of the list.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Sortings.php](Propstack/Sortings.php), [line 953](Propstack/Sortings.php#L953-L960)

### `cfprop_request_header`

*Filter the headers for the request.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$headers` | `array<string,string>` | List of headers.
`$instance` | `\ConnectorForPropstack\Propstack\ApiRequest` | The ApiRequest-object.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/ApiRequest.php](Propstack/ApiRequest.php), [line 126](Propstack/ApiRequest.php#L126-L134)

### `cfprop_log_max_response_length`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`100000` |  | 

Source: [app/Propstack/ApiRequest.php](Propstack/ApiRequest.php), [line 198](Propstack/ApiRequest.php#L198-L198)

### `cfprop_log_mask_personal_data`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$mask` |  | 

Source: [app/Propstack/ApiRequest.php](Propstack/ApiRequest.php), [line 437](Propstack/ApiRequest.php#L437-L437)

### `cfprop_show_empty_placeholders`

*Filter whether placeholders for empty values are shown in widgets.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`Helper::is_rest_request()` |  | 

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Widget_Base.php](Propstack/Widget_Base.php), [line 201](Propstack/Widget_Base.php#L201-L207)

### `cfprop_fields`

*Filter the list of available fields.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$fields` | `array<int,string>` | List of field categories.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Fields.php](Propstack/Fields.php), [line 534](Propstack/Fields.php#L534-L540)

### `cfprop_api_v2_object_fields`

*Filter the names of the fields the API v2 delivers for an object.*

Fields of objects, which are not in this list, are hidden if the API v2 is used.

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$fields` | `array<int,string>` | The names of the fields in the API.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Fields.php](Propstack/Fields.php), [line 742](Propstack/Fields.php#L742-L750)

### `cfprop_field_available_in_api`

*Filter whether the used API version delivers a field of an object.*

This filter is only used if the API v2 is used. Fields which are not delivered are hidden.

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$available` | `bool` | True if the field is delivered.
`$field` | `\ConnectorForPropstack\Propstack\Field_Base` | The field object.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Fields.php](Propstack/Fields.php), [line 820](Propstack/Fields.php#L820-L829)

### `cfprop_import_object_field_value`

*Filter the value of a single field on an immo object during import.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$value` | `mixed` | The value.
`$field` | `\ConnectorForPropstack\Propstack\Field_Base` | The field.
`$post_id` | `int` | The post-ID of the object.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Fields.php](Propstack/Fields.php), [line 905](Propstack/Fields.php#L905-L913)

### `cfprop_reserved_meta_keys`

*Filter the list of meta keys which are used by the fields of this plugin.*

These meta keys are never removed with the values of custom fields in the format up to version 2.0.x.

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$list` | `array<string,bool>` | List of meta keys as keys.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Fields.php](Propstack/Fields.php), [line 1001](Propstack/Fields.php#L1001-L1009)

### `cfprop_field_type`

*Filter the detected field-type of a single field.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$field_type` | `\ConnectorForPropstack\Propstack\FieldType_Base\|false` | The field type.
`$field` | `\ConnectorForPropstack\Propstack\Field_Base` | The field.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Fields.php](Propstack/Fields.php), [line 1067](Propstack/Fields.php#L1067-L1074)

### `cfprop_show_not_set_hint`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$true` |  | 

Source: [app/Propstack/Fields.php](Propstack/Fields.php), [line 1115](Propstack/Fields.php#L1115-L1115)

### `cfprop_show_not_set_hint`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$true` |  | 

Source: [app/Propstack/Fields.php](Propstack/Fields.php), [line 1130](Propstack/Fields.php#L1130-L1130)

### `cfprop_rest_fields`

*Filter the available details-templates for REST API.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$fields` | `array<int,mixed>` | The fields.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0

Source: [app/Propstack/Fields.php](Propstack/Fields.php), [line 1196](Propstack/Fields.php#L1196-L1203)

### `cfprop_respect_hide_address`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$respect` |  | 
`$immo_object` |  | 

Source: [app/Propstack/Fields.php](Propstack/Fields.php), [line 1439](Propstack/Fields.php#L1439-L1439)

### `cfprop_exact_address_fields`

*Filter the list of fields which are hidden if the address of an object should be hidden.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$list` | `array<int,string>` | List of field names.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Fields.php](Propstack/Fields.php), [line 1458](Propstack/Fields.php#L1458-L1464)

### `cfprop_show_field_in_frontend`

*Filter whether a field is shown in the frontend.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$show_field` | `bool` | The result.
`$field` | `\ConnectorForPropstack\Propstack\Field_Base` | The field.
`$immo_object` | `\ConnectorForPropstack\Propstack\ImmoObject` | The object.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Fields.php](Propstack/Fields.php), [line 1516](Propstack/Fields.php#L1516-L1527)

### `cfprop_field_values_batch_size`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$batch_size` |  | 

Source: [app/Propstack/Fields.php](Propstack/Fields.php), [line 1602](Propstack/Fields.php#L1602-L1602)

### `cfprop_filter_is_hidden`

*Filter whether an object filter should be hidden.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$hidden` | `bool` | True if the filter should be hidden.
`$instance` | `\ConnectorForPropstack\Propstack\Filter_Base` | The filter object.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Filter_Base.php](Propstack/Filter_Base.php), [line 121](Propstack/Filter_Base.php#L121-L130)

### `cfprop_get_immo_obj`

*Filter the requested immo object.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$immo_object` | `\ConnectorForPropstack\Propstack\ImmoObject` | The object of the object.
`$language_code` | `string` | The requested language.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/ImmoObjects.php](Propstack/ImmoObjects.php), [line 165](Propstack/ImmoObjects.php#L165-L173)

### `cfprop_object_search_meta_keys`

*Filter the meta keys of objects which are used for the search in the backend.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$meta_keys` | `array<int,string>` | List of meta keys.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/ImmoObjects.php](Propstack/ImmoObjects.php), [line 1483](Propstack/ImmoObjects.php#L1483-L1489)

### `cfprop_prevent_import_of_object_reasons`

*Filter the reasons why the import of an object is prevented.*

Use this to add the reason for an own check on the filter "cfprop_prevent_import_of_object".

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$reasons` | `array<int,string>` | The reasons, each as a complete sentence.
`$immo_object` | `array<string,mixed>` | The object data from API.

**Changelog**

Version | Description
------- | -----------
`2.0.1` | Available since 2.0.1.

Source: [app/Propstack/ImmoObjects.php](Propstack/ImmoObjects.php), [line 1813](Propstack/ImmoObjects.php#L1813-L1823)

### `cfprop_update_object_title`

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$update` |  | 
`$post_id` |  | 
`$title` |  | 
`$immo_object` |  | 
`$language_code` |  | 

Source: [app/Propstack/ImmoObjects.php](Propstack/ImmoObjects.php), [line 2188](Propstack/ImmoObjects.php#L2188-L2188)

### `cfprop_prevent_import_of_object`

*This filter is documented in app/Propstack/Imports/v1/Objects.php*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`false` |  | 
`$result['object']` |  | 

Source: [app/Propstack/ImmoObjects.php](Propstack/ImmoObjects.php), [line 2301](Propstack/ImmoObjects.php#L2301-L2302)

### `cfprop_hide_pro_hints`

*Hide the additional buttons for reviews or pro-version.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$false` | `bool` | Set true to hide the buttons.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0

Source: [app/Propstack/ImmoObjects.php](Propstack/ImmoObjects.php), [line 2659](Propstack/ImmoObjects.php#L2659-L2667)

### `cfprop_field_types`

*Filter the list of available field formats.*

Hint: this hook has been used for field formats and field types in the past. It is still
used here for backward compatibility. Entries which are not field formats are ignored.
Use "cfprop_field_formats" instead.

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$field_formats` |  | 

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/FieldFormats.php](Propstack/FieldFormats.php), [line 67](Propstack/FieldFormats.php#L67-L77)

### `cfprop_field_formats`

*Filter the list of available field formats.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$field_formats` | `array<int,string>` | List of field formats.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/FieldFormats.php](Propstack/FieldFormats.php), [line 79](Propstack/FieldFormats.php#L79-L85)

### `cfprop_filter_hide_field_by_value`

*Prevent the usage of this filter value.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$false` | `bool` | Whether the filter value should be hidden.
`$md5` | `string` | The md5 hash of the field name and the value.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Filters/Cities.php](Propstack/Filters/Cities.php), [line 171](Propstack/Filters/Cities.php#L171-L181)

### `cfprop_filter_hide_field_by_value`

*Prevent the usage of this filter value.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$false` | `bool` | Whether the filter value should be hidden.
`$md5` | `string` | The md5 hash of the field name and the value.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Filters/Cities.php](Propstack/Filters/Cities.php), [line 248](Propstack/Filters/Cities.php#L248-L257)

### `cfprop_register_taxonomies`

*Filter the taxonomies.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$taxonomies` | `array<int,string>` | List of taxonomies.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/Taxonomies.php](Propstack/Taxonomies.php), [line 221](Propstack/Taxonomies.php#L221-L228)

### `cfprop_field_types`

*Filter the list of available field types.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$field_types` | `array<int,string>` | List of field types.

**Changelog**

Version | Description
------- | -----------
`1.0.0` | Available since 1.0.0.

Source: [app/Propstack/FieldTypes.php](Propstack/FieldTypes.php), [line 68](Propstack/FieldTypes.php#L68-L74)

### `cfprop_sorting_is_hidden`

*Filter whether a sorting should be hidden.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$hidden` | `bool` | True if the sorting should be hidden.
`$instance` | `\ConnectorForPropstack\Propstack\Sorting_Base` | The sorting object.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Sorting_Base.php](Propstack/Sorting_Base.php), [line 184](Propstack/Sorting_Base.php#L184-L191)

### `cfprop_sorting_is_available`

*Filter whether a sorting could be used for the given list of objects.*

**Arguments**

Argument | Type | Description
-------- | ---- | -----------
`$available` | `bool` | True if the sorting is available.
`$instance` | `\ConnectorForPropstack\Propstack\Sorting_Base` | The sorting object.
`$context` | `\ConnectorForPropstack\Propstack\Sorting_Context` | The objects of the list.

**Changelog**

Version | Description
------- | -----------
`3.0.0` | Available since 3.0.0.

Source: [app/Propstack/Sorting_Base.php](Propstack/Sorting_Base.php), [line 235](Propstack/Sorting_Base.php#L235-L243)


<p align="center"><a href="https://github.com/pronamic/wp-documentor"><img src="https://cdn.jsdelivr.net/gh/pronamic/wp-documentor@main/logos/pronamic-wp-documentor.svgo-min.svg" alt="Pronamic WordPress Documentor" width="32" height="32"></a><br><em>Generated by <a href="https://github.com/pronamic/wp-documentor">Pronamic WordPress Documentor</a> <code>1.2.0</code></em><p>

