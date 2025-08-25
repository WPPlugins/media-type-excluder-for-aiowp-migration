<?php
/*
Plugin Name: Media Type Excluder For AIOWP Migration
Plugin URI: https://josemortellaro.com/media-type-excluder-for-aiowp-migration/
Description: Excludes specific extensions (e.g., MP3, WAV) from All-in-One WP Migration exports while keeping all other media files.
Version: 1.0.1
Author: Jose Mortellaro
Author URI: https://josemortellaro.com/
Text domain: media-type-excluder-for-aiowp-migration
Domain Path: /languages
Requires at least: 4.9
Tested up to: 6.8
Requires PHP: 7.4
License: GPL v2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
*/

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.
/**
 * Exclude extensions from All-in-One WP Migration export.
 *
 * This plugin uses the `ai1wm_exclude_media_from_export` filter to remove specific file extensions from the export process.
 * types from the exported archive.
 */
add_filter( 'ai1wm_exclude_media_from_export', function( $filters ) {
    if( ! isset( $_POST['ai1wm_no_extensions'] ) || empty( $_POST['ai1wm_no_extensions'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
        return $filters; // If the textarea is not set, return the original filters.
    }
    $upload_dir = wp_get_upload_dir();
    $base_dir   = trailingslashit( $upload_dir['basedir'] );
    $exts       = str_replace( '.', '', sanitize_textarea_field( wp_unslash( $_POST['ai1wm_no_extensions'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
    $extensions = array_filter( array_map( 'trim', explode( ',', $exts ) ) );
    $extensions = apply_filters( 'eafaiowpm_exclude_extensions', $extensions );
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator( $base_dir, RecursiveDirectoryIterator::SKIP_DOTS )
    );
    foreach ( $iterator as $file ) {
        /** @var SplFileInfo $file */
        if ( $file->isFile() ) {
            $ext = strtolower( $file->getExtension() );
            if ( in_array( $ext, $extensions, true ) ) {
                $exclude_paths[] = $file->getPathname();
            }
        }
    }
    return $exclude_paths;
});

// Add textarea to Advanced Options
add_action( 'ai1wm_export_advanced_settings', function() {
    ?>
    <li>
        <label for="ai1wm-no-extensions">
            <?php esc_html_e( 'Exclude file extensions', 'media-type-excluder-for-aiowp-migration' ); ?>
            <textarea id="ai1wm-no-extensions" name="ai1wm_no_extensions" rows="4" style="width: 100%;"><?php echo esc_textarea( get_option( 'ai1wm_no_extensions', '' ) ); ?></textarea>
            <?php esc_html_e( 'Separate them by comma.', 'media-type-excluder-for-aiowp-migration' ); ?>
        </label>
    </li>
    <?php
});