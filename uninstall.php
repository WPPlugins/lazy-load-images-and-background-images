<?php
/**
 * Removes plugin data on uninstall.
 *
 * @package BgImgLazy
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'bgimglazy_option' );
