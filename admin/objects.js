/**
 * Initiate the import of objects.
 */
function propstack_connector_object_import( process_id ) {
  propstack_connector_start_ajax_process( {
    'start_action': 'cfprop_import_objects',
    'start_nonce': propstackConnectorImportJsVars.start_nonce,
    'info_action': 'cfprop_process_info',
    'info_nonce': propstackConnectorImportJsVars.process_info_nonce,
    'process_title': propstackConnectorImportJsVars.title,
    'process_id': process_id
  });
}

/**
 * Initiate the import of files, optional for a single object.
 */
function propstack_connector_object_files_import( process_id, post_id ) {
  propstack_connector_start_ajax_process( {
    'start_action': 'cfprop_import_object_files',
    'start_nonce': propstackConnectorImportJsVars.start_files_nonce,
    'info_action': 'cfprop_process_info',
    'info_nonce': propstackConnectorImportJsVars.process_info_nonce,
    'process_title': propstackConnectorImportJsVars.files_title,
    'post': post_id,
    'process_id': process_id
  });
}

/**
 * Process the queue.
 */
function propstack_connector_queue_process( process_id, post_id ) {
  propstack_connector_start_ajax_process( {
    'start_action': 'cfprop_queue_process',
    'start_nonce': propstackConnectorImportJsVars.start_queue_processing_nonce,
    'info_action': 'cfprop_process_info',
    'info_nonce': propstackConnectorImportJsVars.process_info_nonce,
    'process_title': propstackConnectorImportJsVars.queue_title,
    'post': post_id,
    'process_id': process_id
  });
}


/**
 * Initiate the deletion of objects.
 */
function propstack_connector_object_delete( process_id ) {
  propstack_connector_start_ajax_process( {
    'start_action': 'cfprop_delete_objects',
    'start_nonce': propstackConnectorImportJsVars.delete_start_nonce,
    'info_action': 'cfprop_process_info',
    'info_nonce': propstackConnectorImportJsVars.process_info_nonce,
    'process_title': propstackConnectorImportJsVars.delete_title,
    'process_id': process_id
  });
}

/**
 * Initiate the deletion of object files.
 */
function propstack_connector_object_file_delete( process_id ) {
  propstack_connector_start_ajax_process( {
    'start_action': 'cfprop_delete_object_files',
    'start_nonce': propstackConnectorImportJsVars.delete_files_start_nonce,
    'info_action': 'cfprop_process_info',
    'info_nonce': propstackConnectorImportJsVars.process_info_nonce,
    'process_title': propstackConnectorImportJsVars.delete_files_title,
    'process_id': process_id
  });
}

/**
 * Initiate the reset of the plugin.
 */
function propstack_connector_reset( process_id ) {
  propstack_connector_start_ajax_process( {
    'start_action': 'cfprop_reset_plugin',
    'start_nonce': propstackConnectorImportJsVars.reset_nonce,
    'info_action': 'cfprop_process_info',
    'info_nonce': propstackConnectorImportJsVars.process_info_nonce,
    'process_title': propstackConnectorImportJsVars.reset_title,
    'process_id': process_id
  });
}

let import_running = false;
// marker for progress timeout.
let propstack_connector_progress_timeout = false;
// marker to show the result dialog only once per process.
let propstack_connector_result_shown = false;
// max. number of retries after failed requests in a row.
const propstack_connector_max_retries = 20;
// counter for failed requests of chunks in a row.
let propstack_connector_chunk_retries = 0;
// counter for failed requests of process infos in a row.
let propstack_connector_info_retries = 0;

/**
 * Function to handle any AJAX process.
 *
 * Creates the dialog and starts the polling exactly once. The process itself can run
 * in multiple requests, see propstack_connector_run_ajax_chunk().
 */
function propstack_connector_start_ajax_process( config ) {
  // show progress.
  let dialog_config = {
    detail: {
      className: 'cfprop-dialog',
      title: config.process_title,
      progressbar: {
        active: true,
        progress: 0,
        id: 'progress',
        label_id: 'progress_status'
      },
    }
  }
  propstack_connector_create_dialog( dialog_config );

  // show a hint until the first status from the server arrives.
  setTimeout( function() {
    jQuery( '#progress_status' ).html( propstackConnectorImportJsVars.starting_text );
  }, 20 );

  // mark in JS as running.
  import_running = true;
  propstack_connector_result_shown = false;
  propstack_connector_chunk_retries = 0;
  propstack_connector_info_retries = 0;

  // get info about progress, start immediately so a very fast process is not missed.
  propstack_connector_ajax_process( config );

  // run the first chunk.
  propstack_connector_run_ajax_chunk( config );
}

/**
 * Run a single chunk of an AJAX process.
 *
 * Restarts itself as long as the server answers with "load_more". The dialog and the
 * polling of the progress are not touched here, they belong to the whole process.
 */
function propstack_connector_run_ajax_chunk( config ) {
  jQuery.ajax({
    type: "POST",
    url: propstackConnectorImportJsVars.ajax_url,
    data: {
      'action': config.start_action,
      'nonce': config.start_nonce,
      'post': config.post,
      'process_id': config.process_id
    },
    success: function( response ) {
      // reset the retry counter.
      propstack_connector_chunk_retries = 0;

      if( response && response.load_more ) {
        // continue with the next chunk.
        propstack_connector_run_ajax_chunk( config );
      }
      else {
        // mark import as not running.
        import_running = false;
      }
    },
    error: function( jqXHR, textStatus, errorThrown ) {
      // a gateway timeout does not mean the import stopped - the server may still be working.
      // but stop after too many failed requests in a row.
      if( ( jqXHR.status === 0 || jqXHR.status === 502 || jqXHR.status === 504 ) && propstack_connector_chunk_retries < propstack_connector_max_retries ) {
        propstack_connector_chunk_retries++;

        // wait a moment and continue with the next chunk.
        setTimeout( function() { propstack_connector_run_ajax_chunk( config ) }, 5000 );

        return;
      }

      // stop the process and show the error.
      propstack_connector_stop_with_error( errorThrown );
    }
  });
}

/**
 * Stop the process, its polling and show the error.
 */
function propstack_connector_stop_with_error( errorThrown ) {
  // mark import as not running and stop the polling.
  import_running = false;
  clearTimeout( propstack_connector_progress_timeout );

  // bail if the result or an error has already been shown.
  if( propstack_connector_result_shown ) {
    return;
  }

  // show the error instead of the result.
  propstack_connector_result_shown = true;
  propstack_connector_ajax_error_dialog( errorThrown )
}

/**
 * Get info until import is done.
 */
function propstack_connector_ajax_process( config ) {
  jQuery.ajax( {
    type: "POST",
    url: propstackConnectorImportJsVars.ajax_url,
    data: {
      'action': config.info_action,
      'nonce': config.info_nonce,
      'process_id': config.process_id
    },
    error: function( jqXHR, textStatus, errorThrown ) {
      // retry while the process is still running, the request may have been dropped.
      if ( import_running && propstack_connector_info_retries < propstack_connector_max_retries ) {
        propstack_connector_info_retries++;
        propstack_connector_progress_timeout = setTimeout( function () {
          propstack_connector_ajax_process( config )
        }, 1000 );

        return;
      }

      propstack_connector_stop_with_error( errorThrown );
    },
    success: function (data) {
      // check the response, it must be an array with the process infos.
      let dialog_config = false;
      if( Array.isArray( data ) && data.length >= 5 && data[4] ) {
        try {
          dialog_config = JSON.parse( data[4] );
        }
        catch( e ) {
          dialog_config = false;
        }
      }

      // handle an invalid response like an error.
      if( false === dialog_config ) {
        if ( import_running && propstack_connector_info_retries < propstack_connector_max_retries ) {
          propstack_connector_info_retries++;
          propstack_connector_progress_timeout = setTimeout( function () {
            propstack_connector_ajax_process( config )
          }, 1000 );
          return;
        }
        propstack_connector_stop_with_error( '' );
        return;
      }

      // reset the retry counter.
      propstack_connector_info_retries = 0;

      let count = parseInt( data[0] );
      let max = parseInt( data[1] );
      let running = parseInt( data[2] );
      let status = data[3];

      // show progress, but only if the maximum is already known.
      if( max > 0 ) {
        jQuery( '#progress' ).attr( 'value', (count / max) * 100 );
      }
      else {
        jQuery( '#progress' ).removeAttr( 'value' );
      }
      if( status ) {
        jQuery( '#progress_status' ).html( status );
      }

      /**
       * If import is still running, get next info in 500ms.
       * If import is not running and error occurred, show the error.
       * If import is not running and no error occurred, show ok-message.
       */
      if (running >= 1 || import_running) {
        // remember the timeout so it can be stopped on an error.
        propstack_connector_progress_timeout = setTimeout( function () {
          propstack_connector_ajax_process( config )
        }, 500 );
      } else if ( ! propstack_connector_result_shown ) {
        // show the result only once.
        propstack_connector_result_shown = true;
        propstack_connector_create_dialog( dialog_config );
      }
    }
  } )
}
