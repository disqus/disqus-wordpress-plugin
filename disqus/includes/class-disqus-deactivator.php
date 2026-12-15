<?php
/**
 * Fired during plugin deactivation
 *
 * @link       https://disqus.com
 * @since      3.0
 *
 * @package    Disqus
 * @subpackage Disqus/includes
 */

/**
 * Fired during plugin deactivation.
 *
 * This class defines all code necessary to run during the plugin's deactivation.
 *
 * @since      3.0
 * @package    Disqus
 * @subpackage Disqus/includes
 * @author     Ryan Valentin <ryan@disqus.com>
 */
class Disqus_Deactivator {

	/**
	 * Short Description. (use period)
	 *
	 * Long Description.
	 *
	 * @since    3.0
	 */
	public static function deactivate() {
		// TODO: Call Disqus to disable syncing webhooks?

		// Drop Boards History Mode rules before flush so they are not re-saved while
		// the plugin is still loaded for this deactivation request.
		if ( ! class_exists( 'Disqus_Boards' ) ) {
			require_once plugin_dir_path( __FILE__ ) . 'class-disqus-boards.php';
		}
		Disqus_Boards::unregister_rewrite_rules();

		flush_rewrite_rules( false );
	}

}
