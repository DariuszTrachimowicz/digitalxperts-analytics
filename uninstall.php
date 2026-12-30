<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
delete_option( 'axlicz' );
delete_site_transient( 'axlicz_release' );
