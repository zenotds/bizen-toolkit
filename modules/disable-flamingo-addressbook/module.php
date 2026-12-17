<?php
/**
 * Disable Flamingo Addressbook module.
 *
 * Bizen module — written and maintained by Bizen (https://bizen.it).
 *
 * Started as a vendored copy of Disable Flamingo Addressbook v1.0 by Christian
 * Sabo (GPL-2.0+, https://wordpress.org/plugins/disable-flamingo-addressbook/).
 * Now maintained in-house and no longer tracked upstream; upstream 1.1 only
 * changed the text domain.
 *
 * Stops Flamingo from collecting personal data into its address book:
 * unhooks the user-profile and comment listeners, and blanks the contact
 * args so Flamingo_Contact::add() aborts (it bails on an empty email).
 * Existing address book entries are not affected.
 *
 * Also hides the Address Book screen from the
 * admin menu and redirects direct URL access to the Inbound Messages list.
 */

defined( 'ABSPATH' ) || exit;

return new class extends Bizen_Module {

	public function get_id(): string {
		return 'disable-flamingo-addressbook';
	}

	public function get_name(): string {
		return __( 'Disable Flamingo Addressbook', 'bizen-toolkit' );
	}

	public function get_description(): string {
		return __( 'Prevents Flamingo from saving any data to its address book — form submissions are still stored in the inbound messages log.', 'bizen-toolkit' );
	}

	public function get_summary(): string {
		return __( 'Flamingo stops filling its address book; inbound messages are still stored.', 'bizen-toolkit' );
	}

	public function get_category(): string {
		return 'form';
	}

	public function get_dependencies(): array {
		return [ 'flamingo/flamingo.php' ];
	}

	public function get_conflicts(): array {
		return [
			[ 'file' => 'disable-flamingo-addressbook/disable-flamingo-addressbook.php', 'name' => 'Disable Flamingo Addressbook' ],
		];
	}

	public function boot(): void {
		// Flamingo registers these at plugin file load, so they exist by the
		// time modules boot (plugins_loaded/999) and can be removed directly.
		remove_action( 'profile_update', 'flamingo_user_profile_update' );
		remove_action( 'user_register', 'flamingo_user_profile_update' );
		remove_action( 'wp_insert_comment', 'flamingo_insert_comment' );
		remove_action( 'transition_comment_status', 'flamingo_transition_comment_status', 10 );

		add_filter( 'flamingo_add_contact', [ $this, 'blank_contact' ] );

		// Flamingo adds its menu at admin_menu/8; remove the Address Book
		// entry after that. With the 'flamingo' submenu gone, the top-level
		// Flamingo link points to the first remaining submenu (Inbound Messages).
		add_action( 'admin_menu', [ $this, 'remove_addressbook_menu' ], 20 );
		add_action( 'admin_init', [ $this, 'redirect_addressbook_page' ] );
	}

	public function remove_addressbook_menu(): void {
		remove_submenu_page( 'flamingo', 'flamingo' );
	}

	/** The Address Book page stays reachable via URL even without its menu entry. */
	public function redirect_addressbook_page(): void {
		if ( 'flamingo' === ( $_GET['page'] ?? '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			wp_safe_redirect( admin_url( 'admin.php?page=flamingo_inbound' ) );
			exit;
		}
	}

	/** Returns empty contact args so Flamingo_Contact::add() discards the entry. */
	public function blank_contact( $args ): array {
		return [
			'email' => '',
			'name'  => '',
			'props' => [],
		];
	}
};
