<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
delete_option( 'axlicz' );
delete_option( 'axlicz_report_key' );
delete_site_transient( 'axlicz_release' );
