jQuery(document).ready(function($) {
  // add option near to list-headline.
  $( 'body.post-type-cfprop_object:not(.cfprop-hide-buttons) h1.wp-heading-inline, body.settings_page_connector-for-propstack:not(.cfprop-hide-buttons) h1.wp-heading-inline' ).after( '<a class="page-title-action cfprop-pro-hint" href="' + propstackConnectorJsVars.pro_url + '" target="_blank">' + propstackConnectorJsVars.title_get_pro + '</a>' );
  $( 'body.post-type-cfprop_object h1.wp-heading-inline' ).after( '<a class="page-title-action cfprop-import-hint" href="' + propstackConnectorJsVars.import_url + '">' + propstackConnectorJsVars.title_run_import + '</a>' );
  $( 'body.settings_page_propstack-connector h1.wp-heading-inline' ).after( '<a class="page-title-action cfprop-objects" href="' + propstackConnectorJsVars.objects_url + '">' + propstackConnectorJsVars.title_objects + '</a>' );
  $( 'body.post-type-cfprop_object:not(.cfprop-hide-buttons) h1.wp-heading-inline, body.settings_page_connector-for-propstack:not(.cfprop-hide-buttons) h1.wp-heading-inline' ).each( function () {
    let button = document.createElement( 'a' );
    button.className = 'review-hint-button page-title-action';
    button.href = propstackConnectorJsVars.review_url;
    button.innerHTML = propstackConnectorJsVars.title_rate_us;
    button.target = '_blank';
    this.after( button );
  } )

  /**
   * Get the content for the dialog via AJAX for dynamic content-changes.
   */
  $('a.cfprop-import-hint').on('click', function (e) {
    e.preventDefault();
    cfprop_get_import_dialog();
  });

  /**
   * Open an entry of the WordPress help via links with the class "cfprop-open-help".
   *
   * The link names the entry via the attribute "data-help-entry" or via an anchor like "#cfprop-help-insufficient_permissions" as href.
   * If the entry is not available on the actual page, the link is followed (it leads to the settings, where the entry is opened).
   */
  $( document ).on( 'click', 'a.cfprop-open-help', function ( e ) {
    let entry = $( this ).data( 'help-entry' );
    if ( ! entry ) {
      let href = $( this ).attr( 'href' ) || '';
      if ( href.indexOf( '#cfprop-help-' ) === 0 ) {
        entry = href.substring( 13 );
      }
    }

    // bail if the entry is not available on this page.
    if ( ! entry || ! cfprop_open_help_entry( entry ) ) {
      return;
    }

    e.preventDefault();
  } );

  /**
   * Open the help entry which is requested via the URL parameter "cfprop_help".
   */
  let requested_help = new URLSearchParams( window.location.search ).get( 'cfprop_help' );
  if ( requested_help && /^[a-z0-9_]+$/.test( requested_help ) ) {
    cfprop_open_help_entry( requested_help );
  }

  /**
   * Copy strings via click.
   */
  $("body.post-type-cfprop_object code, .etfw-transient code, body.settings_page_connector-for-propstack code").on("click", function() {
    $(this).removeClass("copied");
    if( propstack_connector_copy_to_clipboard($(this).html().trim()) ) {
      $(this).addClass("copied");
    }
  });
});

/**
 * Add search and filter to a list of fields in the settings.
 *
 * @param list The element which gets the toolbar.
 */
function cfprop_add_fields_toolbar( list ) {
  const $ = jQuery;
  const texts = propstackConnectorJsVars;

  // get the groups and fields on each usage, as the DataView could render them again.
  const get_groups = () => Array.from( list.querySelectorAll( 'details' ) );
  const get_fields = () => Array.from( list.querySelectorAll( 'tr[data-field], .components-checkbox-control' ) );
  let search_active = false;

  // create the toolbar, the marker prevents that the form is handled as changed by a search.
  const search = $( '<input type="search">' ).attr( { placeholder: texts.fields_search, 'aria-label': texts.fields_search } ).data( 'dirtyInitialValue', '' );
  const only_examples = $( '<button type="button" class="button" aria-pressed="false"></button>' ).text( texts.fields_only_examples );
  const amount = $( '<span role="status"></span>' );
  const toolbar = $( '<div class="cfprop-fields-toolbar"></div>' ).append( search, only_examples );
  if ( get_groups().length > 0 ) {
    toolbar.append( $( '<button type="button" class="button"></button>' ).text( texts.fields_toggle ).on( 'click', function () {
      const open = get_groups().some( ( group ) => ! group.open && ! group.hidden );
      get_groups().forEach( ( group ) => { group.open = open; } );
    } ) );
  }
  $( list ).prepend( toolbar.append( amount ) );

  // show only the matching fields.
  const filter = function () {
    const words = search.val().toLowerCase().split( /\s+/ ).filter( Boolean );
    const with_example = 'true' === only_examples.attr( 'aria-pressed' );
    const active = words.length > 0 || with_example;
    let count = 0;

    get_fields().forEach( ( field ) => {
      const text = ( field.dataset.field || field.textContent ).toLowerCase();
      const has_example = '1' === field.dataset.example || null !== field.querySelector( '.cfprop-fields-example' );
      field.hidden = ! words.every( ( word ) => text.includes( word ) ) || ( with_example && ! has_example );
      count += field.hidden ? 0 : 1;
    } );

    // show only groups with matching fields and remember which of them are open before the search.
    get_groups().forEach( ( group ) => {
      if ( active && ! search_active ) {
        group.cfprop_open = group.open;
      }
      group.hidden = null === group.querySelector( 'tr[data-field]:not([hidden])' );
      if ( active || search_active ) {
        group.open = active || true === group.cfprop_open;
      }
    } );
    search_active = active;
    amount.text( active ? texts.fields_found + ' ' + count : '' );
  };

  search.on( 'input', function () {
    search.data( 'dirtyInitialValue', search.val() );
    filter();
  } ).on( 'keydown', function ( e ) {
    // do not submit the settings.
    if ( 'Enter' === e.key ) {
      e.preventDefault();
    }
  } );
  only_examples.on( 'click', function () {
    only_examples.attr( 'aria-pressed', 'true' === only_examples.attr( 'aria-pressed' ) ? 'false' : 'true' ).toggleClass( 'active' );
    filter();
  } );
}

/**
 * Add the toolbar to each list of fields, which does not have one.
 */
function cfprop_add_fields_toolbars() {
  document.querySelectorAll( '.cfprop-fields, .esfw-field[class*="esfw-field--cfprop_disabled_fields_"], .esfw-field[class*="esfw-field--cfprop_content_fields_"]' ).forEach( ( list ) => {
    if ( ! list.querySelector( '.cfprop-fields-toolbar' ) && list.querySelector( 'tr[data-field], .components-checkbox-control' ) ) {
      cfprop_add_fields_toolbar( list );
    }
  } );
}
jQuery( cfprop_add_fields_toolbars );

/**
 * Bind events in DataView.
 */
( function ( hooks ) {
  'use strict';

  hooks.addAction(
    'esfw.settingsPage.mounted',
    'connector-pro-propstack/copy',
    function () {
      // add the search to the lists of fields, also after the change of a tab, which renders them later.
      cfprop_add_fields_toolbars();
      new MutationObserver( cfprop_add_fields_toolbars ).observe( document.getElementById( 'wpbody-content' ) || document.body, { childList: true, subtree: true } );

      jQuery( document ).on(
        "click",
        "body.settings_page_connector-for-propstack code",
        function() {
          jQuery(this).removeClass("copied");
          if( propstack_connector_copy_to_clipboard(jQuery(this).html().trim()) ) {
            jQuery(this).addClass("copied");
          }
        }
      );
    }
  );

} )( wp.hooks );

/**
 * Get the import dialog via AJAX.
 */
function cfprop_get_import_dialog() {
  // get the dialog via AJAX.
  jQuery.ajax({
    type: "POST",
    url: propstackConnectorJsVars.ajax_url,
    data: {
      'action': 'cfprop_get_import_dialog',
      'nonce': propstackConnectorJsVars.get_import_dialog_nonce
    },
    error: function( jqXHR, textStatus, errorThrown ) {
      propstack_connector_ajax_error_dialog( errorThrown )
    },
    success: function( result ) {
      propstack_connector_create_dialog( result );
    }
  });
}

/**
 * Helper to create a new dialog with the given config.
 *
 * @param config
 */
function propstack_connector_create_dialog( config ) {
  document.body.dispatchEvent(new CustomEvent("easy-dialog-for-wordpress", config));
}


/**
 * Define dialog for AJAX-errors.
 */
function propstack_connector_ajax_error_dialog( errortext, texts ) {
  if( errortext === undefined || errortext.length === 0 ) {
    errortext = propstackConnectorJsVars.generell_error_text;
  }
  let message = '<p>' + propstackConnectorJsVars.txt_error + '</p>';
  message = message + '<ul>';
  if( texts && texts[errortext] ) {
    message = message + '<li>' + texts[errortext] + '</li>';
  }
  else {
    message = message + '<li>' + errortext + '</li>';
  }
  message = message + '</ul>';

  // show dialog.
  let dialog_config = {
    detail: {
      title: propstackConnectorJsVars.title_error,
      texts: [
        message
      ],
      buttons: [
        {
          'action': 'location.reload();',
          'variant': 'primary',
          'text': propstackConnectorJsVars.lbl_ok
        }
      ]
    }
  }
  propstack_connector_create_dialog( dialog_config );
}

/**
 * Copy a given text to the clipboard.
 *
 * @param text The text to copy.
 */
function propstack_connector_copy_to_clipboard( text ) {
  let helper = document.createElement("textarea");
  document.body.appendChild(helper);
  helper.value = text.replace(/(<([^>]+)>)/gi, "");
  helper.select();
  if( document.execCommand("copy") ) {
    document.body.removeChild(helper);
    return true;
  }
  document.body.removeChild(helper);
  return false;
}

/**
 * Open the WordPress help and show the given entry.
 *
 * Opens the help, shows the tab which contains the entry, expands the entry and scrolls to it.
 *
 * @param {string} entry The internal name of the entry.
 * @returns {boolean} True if the entry exists on this page.
 */
function cfprop_open_help_entry( entry ) {
  let entry_obj = document.getElementById( 'cfprop-help-' + entry );

  // bail if the entry is not available on this page.
  if ( ! entry_obj ) {
    return false;
  }

  // get the tab which contains the entry.
  let panel = entry_obj.closest( '.help-tab-content' );
  if ( ! panel ) {
    return false;
  }
  let tab_link = jQuery( '#' + CSS.escape( panel.id.replace( 'tab-panel-', 'tab-link-' ) ) + ' a' );

  // open the help if it is closed.
  if ( ! jQuery( '#contextual-help-wrap' ).is( ':visible' ) ) {
    jQuery( '#contextual-help-link' ).trigger( 'click' );
  }

  // show the tab.
  tab_link.trigger( 'click' );

  // collapse the other entries of this tab, expand the requested entry and mark it.
  panel.querySelectorAll( 'details.cfprop-knowledge-center-entry[open]' ).forEach( function ( details ) {
    if ( details !== entry_obj ) {
      details.open = false;
    }
  } );
  entry_obj.open = true;
  entry_obj.classList.remove( 'cfprop-highlight' );
  void entry_obj.offsetWidth;
  entry_obj.classList.add( 'cfprop-highlight' );

  // scroll to the entry after the help has been opened.
  setTimeout( function () {
    entry_obj.scrollIntoView( { behavior: 'smooth', block: 'start' } );
  }, 300 );
  return true;
}
