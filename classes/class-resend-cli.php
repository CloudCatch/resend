<?php
/**
 * Resend WP_CLI class.
 *
 * @package CloudCatch\Resend
 */

namespace CloudCatch\Resend;

/**
 * Resend PHPMailer class.
 */
class Resend_CLI extends \WP_CLI_Command {

	/**
	 * Send a test email to the site's admin address.
	 *
	 * @param array $args       The arguments.
	 * @param array $assoc_args The associative arguments.
	 *
	 * @return void
	 */
	public function send_test( $args, $assoc_args ) {
		$recipient = (string) get_option( 'admin_email' );

		$subject = 'Test email from Resend';

		$message = 'This is a test email from Resend.';

		// Resend's own test inbox, so nobody else gets a copy.
		$headers = array(
			'Cc: delivered@resend.dev',
			'Bcc: delivered@resend.dev',
			"Reply-To: {$recipient}",
		);

		$sent = wp_mail( $recipient, $subject, $message, $headers );

		if ( ! $sent ) {
			\WP_CLI::error( 'Email not sent.' );
		}

		\WP_CLI::success( 'Email sent.' );
	}
}
