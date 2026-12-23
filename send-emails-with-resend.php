<?php
/**
 * Plugin Name:       Send Emails with Resend
 * Description:       Send emails using the Resend PHP SDK
 * Requires at least: 6.0.0
 * Requires PHP:      8.1
 * Version:           0.0.0-development
 * Author:            CloudCatch LLC
 * Author URI:        https://cloudcatch.io
 * License:           GPL v2 or later
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       send-emails-with-resend
 *
 * @package CloudCatch\Resend
 */

namespace CloudCatch\Resend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Load Composer dependencies.
require_once __DIR__ . '/vendor/autoload.php';

// Load CLI.
if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once __DIR__ . '/classes/class-resend-cli.php';

	\WP_CLI::add_command( 'resend', __NAMESPACE__ . '\Resend_CLI' );
}

/**
 * Handle PHPMailer.
 *
 * @param \PHPMailer\PHPMailer\PHPMailer $phpmailer The PHPMailer instance.
 *
 * @return void
 */
function handle_phpmailer( &$phpmailer ) {
	require_once __DIR__ . '/classes/class-resend-phpmailer.php';

	// With exceptions on, like core's own instance, so wp_mail() can report a failure.
	$resend         = new Resend_PHPMailer( true );
	$resend->Mailer = 'resend';

	$old_phpmailer   = $phpmailer;
	$old_recipients  = $old_phpmailer->getToAddresses();
	$old_cc          = $old_phpmailer->getCcAddresses();
	$old_bcc         = $old_phpmailer->getBccAddresses();
	$old_reply_to    = $old_phpmailer->getReplyToAddresses();
	$old_headers     = $old_phpmailer->getCustomHeaders();
	$old_attachments = $old_phpmailer->getAttachments();

	$phpmailer              = $resend;
	$phpmailer->Mailer      = 'resend';
	$phpmailer->SMTPDebug   = 2;
	$phpmailer->Debugoutput = array( $phpmailer, 'log' );

	/**
	 * Add recipients
	 *
	 * @var array<array-key, string|array<array-key, string>> $old_recipients
	 */
	foreach ( $old_recipients as $recipient ) {
		$phpmailer->addAddress( $recipient[0], $recipient[1] );
	}

	/**
	 * Add CC
	 *
	 * @var array<array-key, string|array<array-key, string>> $old_cc
	 */
	foreach ( $old_cc as $cc ) {
		$phpmailer->addCC( $cc[0], $cc[1] );
	}

	/**
	 * Add BCC
	 *
	 * @var array<array-key, string|array<array-key, string>> $old_bcc
	 */
	foreach ( $old_bcc as $bcc ) {
		$phpmailer->addBCC( $bcc[0], $bcc[1] );
	}

	/**
	 * Add reply-to
	 *
	 * @var array<array-key, string|array<array-key, string>> $old_reply_to
	 */
	foreach ( $old_reply_to as $reply_to ) {
		$phpmailer->addReplyTo( $reply_to[0], $reply_to[1] );
	}

	/**
	 * Add custom headers
	 *
	 * @var array<int, array{ 0: string, 1: string }> $old_headers
	 */
	foreach ( $old_headers as $header ) {
		$phpmailer->addCustomHeader( $header[0], $header[1] );
	}

	/**
	 * Add attachments
	 *
	 * @var array<int, array{ 0: string, 1: string, 2: string, 3: string, 4: string, 5: bool, 6: string, 7: string }> $old_attachments
	 */
	foreach ( $old_attachments as $attachment ) {
		if ( $attachment[5] ) {
			$phpmailer->addStringAttachment( $attachment[0], $attachment[1], $attachment[3], $attachment[4], $attachment[6] );
			continue;
		}

		$phpmailer->addAttachment( $attachment[0], $attachment[2], $attachment[3], $attachment[4], $attachment[6] );
	}

	$phpmailer->Subject = $old_phpmailer->Subject;

	$body = $old_phpmailer->Body;

	if ( 'text/plain' === $old_phpmailer->ContentType ) {
		$body = nl2br( esc_html( $body ) );
	}

	$phpmailer->Body = $body;
}
add_action( 'phpmailer_init', __NAMESPACE__ . '\handle_phpmailer', 1000, 1 );

/**
 * Register the settings page.
 *
 * @return void
 */
function admin_settings() {

	require_once __DIR__ . '/classes/class-resend-settings.php';

	$settings = new Resend_Settings();
	$settings
		/* translators: %s: Resend.com API URL */
		->registerField( 'api_key', 'password', 'API Key', sprintf( __( 'You can find your API key here: %s', 'send-emails-with-resend' ), make_clickable( 'https://resend.com/api-keys' ) ), true )
		->registerField( 'from_email', 'email', 'From Email', esc_html__( 'The email domain should match a verified sending domain.', 'send-emails-with-resend' ), true )
		->registerField( 'from_name', 'text', 'From Name', '', false );

	add_options_page(
		esc_html__( 'Resend', 'send-emails-with-resend' ),
		esc_html__( 'Resend', 'send-emails-with-resend' ),
		'manage_options',
		'resend',
		array( $settings, 'renderSettings' )
	);
}
add_action( 'admin_menu', __NAMESPACE__ . '\admin_settings', 10, 0 );

/**
 * Send a test email.
 *
 * @return void
 */
function send_test_email(): void {
	$security = isset( $_POST['resend_send_test_email_nonce'] ) && is_scalar( $_POST['resend_send_test_email_nonce'] ) ? sanitize_key( wp_unslash( $_POST['resend_send_test_email_nonce'] ) ) : '';
	$email    = isset( $_POST['resend_test_email'] ) && is_scalar( $_POST['resend_test_email'] ) ? sanitize_email( wp_unslash( $_POST['resend_test_email'] ) ) : '';

	if ( ! $security ) {
		return;
	}

	if ( false === wp_verify_nonce( $security, 'resend_send_test_email' ) ) {
		wp_die( esc_html__( 'Nonce verification failed.', 'send-emails-with-resend' ) );
	}

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to do this.', 'send-emails-with-resend' ) );
	}

	if ( ! $email ) {
		wp_die( esc_html__( 'No email address provided.', 'send-emails-with-resend' ) );
	}

	if ( false === is_email( $email ) ) {
		wp_die( esc_html__( 'Invalid email address.', 'send-emails-with-resend' ) );
	}

	$email_template = __DIR__ . '/public/success.html';

	if ( ! file_exists( $email_template ) || ! is_readable( $email_template ) ) {
		wp_die( esc_html__( 'The email template does not exist.', 'send-emails-with-resend' ) );
	}

	$body = file_get_contents( $email_template ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents

	$sent = wp_mail(
		$email,
		__( 'Test Email', 'send-emails-with-resend' ),
		$body,
		array(
			'Content-Type: text/html; charset=UTF-8',
		)
	);

	if ( ! $sent ) {
		add_settings_error( 'resend', 'resend_send_test_email', esc_html__( 'The email could not be sent.', 'send-emails-with-resend' ) );
	} else {
		add_settings_error( 'resend', 'resend_send_test_email', esc_html__( 'The email was sent.', 'send-emails-with-resend' ), 'updated' );
	}

	set_transient( 'settings_errors', get_settings_errors(), 30 );

	$goback = add_query_arg( 'settings-updated', 'true', wp_get_referer() );

	wp_safe_redirect( $goback );
	exit;
}
add_action( 'admin_init', __NAMESPACE__ . '\send_test_email', 10, 0 );

/**
 * Delete the log, and its folder, that older versions kept at a public address: uploads/resend/resend.log.
 *
 * Runs until the log is gone, then never again. Other files in the folder are kept.
 *
 * @return void
 */
function delete_old_log(): void {
	if ( get_option( 'resend_old_log_deleted' ) ) {
		return;
	}

	$directory = wp_upload_dir()['basedir'] . '/resend';
	$pattern   = $directory . '/resend*.log';

	foreach ( (array) glob( $pattern ) as $file ) {
		wp_delete_file( (string) $file );
	}

	if ( glob( $pattern ) ) {
		return;
	}

	// An empty folder still lists "." and "..".
	if ( is_dir( $directory ) && 2 === count( (array) scandir( $directory ) ) ) {
		rmdir( $directory ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
	}

	update_option( 'resend_old_log_deleted', '1' );
}
add_action( 'admin_init', __NAMESPACE__ . '\delete_old_log', 10, 0 );
