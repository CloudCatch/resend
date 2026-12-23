<?php
/**
 * Resend PHPMailer class.
 *
 * @package CloudCatch\Resend
 */

namespace CloudCatch\Resend;

use ResendWP\Monolog\Logger;
use ResendWP\Monolog\Handler\StreamHandler;
use ResendWP_Resend as Resend;
use ResendWP\Resend\Client;

/**
 * Resend PHPMailer class.
 */
class Resend_PHPMailer extends \PHPMailer\PHPMailer\PHPMailer {

	/**
	 * Headers that describe how the message is encoded, in lower case. Resend sets these itself.
	 *
	 * @var string[]
	 */
	private const ENCODING_HEADERS = array( 'content-transfer-encoding', 'content-type', 'mime-version' );

	/**
	 * The logger.
	 *
	 * @var ?Logger
	 */
	protected $logger;

	/**
	 * The Resend instance.
	 *
	 * @var ?Client
	 */
	protected $resend;

	/**
	 * Resend_PHPMailer constructor.
	 *
	 * @param bool|null $exceptions The exceptions.
	 */
	public function __construct( $exceptions = null ) {
		$this->setupLogger();

		parent::__construct( $exceptions );
	}

	/**
	 * Initialize the Resend client.
	 *
	 * @return Client
	 */
	public function resend() {
		if ( ! $this->resend ) {
			$settings = $this->getSettings();

			$this->resend = Resend::client( (string) $settings['api_key'] );
		}

		return $this->resend;
	}

	/**
	 * Initialize the logger.
	 *
	 * @return void
	 */
	protected function setupLogger(): void {
		if ( ! $this->logger ) {
			$this->logger = new Logger( 'resend' );

			$this->logger->pushHandler(
				new StreamHandler(
					// The uploads folder is public, so the log's folder has a name that can't be guessed.
					wp_upload_dir()['basedir'] . '/resend-' . wp_hash( 'resend-log' ) . '/resend.log',
					100
				)
			);

			// Allow third parties to push additional handlers, etc.
			do_action_ref_array( 'resend_logger', array( &$this->logger ) );
		}
	}

	/**
	 * Format the sender.
	 *
	 * The settings are the default, and WordPress' own filters can change them. A "From" header isn't used,
	 * because contact forms often set it to the visitor's address, which isn't on a verified domain.
	 *
	 * @return string
	 */
	protected function formatFrom(): string {
		$settings = $this->getSettings();

		// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core filters.
		$from_email = (string) apply_filters( 'wp_mail_from', (string) $settings['from_email'] );
		$from_name  = (string) apply_filters( 'wp_mail_from_name', (string) $settings['from_name'] );
		// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

		if ( empty( $from_name ) ) {
			return $from_email;
		}

		return sprintf( '%s <%s>', $from_name, $from_email );
	}

	/**
	 * Format the PHPMailer recipients.
	 *
	 * @param string $type The recipient type.
	 *
	 * @throws \Exception If the recipient type is invalid.
	 *
	 * @return array
	 */
	protected function formatRecipients( $type = 'to' ): array {
		$recipients = array();

		if ( ! property_exists( $this, $type ) ) {
			throw new \Exception( 'Invalid recipient type.' );
		}

		/** @var array<array-key, string|array<array-key, string>> $property */
		$property = $this->$type;

		foreach ( $property as $recipient ) {
			if ( is_array( $recipient ) ) {
				$recipients[] = $recipient[0];
			} else {
				$recipients[] = $recipient;
			}
		}

		return $recipients;
	}

	/**
	 * Format the PHPMailer attachments.
	 *
	 * @return array<array-key, array<string, string>>
	 */
	protected function formatAttachments(): array {
		$attachments = array();

		foreach ( $this->attachment as $attachment ) {
			/**
			 * @var array{
			 *     0: string,
			 *     1: string,
			 *     2: string,
			 *     3: string,
			 *     4: string,
			 *     5: bool,
			 *     6: string,
			 *     7: string
			 * } $attachment
			 */
			$content = $attachment[5] ? base64_encode( $attachment[0] ) : $this->encodeFile( $attachment[0] );

			$attachments[] = array(
				'content'  => $content,
				'filename' => $attachment[2],
				'type'     => $attachment[4],
			);
		}

		return $attachments;
	}

	/**
	 * Format the PHPMailer custom headers.
	 *
	 * @return array<string, string>
	 */
	protected function formatHeaders(): array {
		$headers = array();

		foreach ( $this->getCustomHeaders() as $header ) {
			if ( in_array( strtolower( $header[0] ), self::ENCODING_HEADERS, true ) ) {
				continue;
			}

			$headers[ $header[0] ] = $header[1];
		}

		return $headers;
	}

	/**
	 * Check if the email was sent successfully.
	 *
	 * @param array $email The response from Resend.
	 * @return bool
	 */
	protected function emailSuccessful( array $email ): bool {
		if ( isset( $email['id'] ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Resend the email.
	 *
	 * @param string $header The email header.
	 * @param string $body   The email body.
	 *
	 * @throws \PHPMailer\PHPMailer\Exception To be sent back to PHPMailer to catch.
	 *
	 * @return bool
	 */
	protected function resendSend( string $header, string $body ): bool {
		try {
			$parameters = array(
				'from'        => $this->formatFrom(),
				'subject'     => $this->Subject,
				'html'        => $this->Body,
				'to'          => $this->formatRecipients(),
				'bcc'         => $this->formatRecipients( 'bcc' ),
				'cc'          => $this->formatRecipients( 'cc' ),
				'reply_to'    => $this->formatRecipients( 'ReplyTo' ),
				'attachments' => $this->formatAttachments(),
			);

			$headers = $this->formatHeaders();

			// Left out when empty, because the API expects an object and PHP encodes an empty array as a list.
			if ( $headers ) {
				$parameters['headers'] = $headers;
			}

			$email = $this->resend()->emails->send( $parameters )->toArray();
		} catch ( \Exception $e ) {
			$email = array(
				'message' => $e->getMessage(),
			);
		}

		if ( ! $this->emailSuccessful( $email ) ) {
			throw new \PHPMailer\PHPMailer\Exception( esc_html( (string) $email['message'] ) );
		}

		return true;
	}

	/**
	 * Log the error.
	 *
	 * @param string $message The log message.
	 * @param int    $level  The PHPMailer debug level.
	 * @return void
	 */
	protected function log( $message, $level ) {
		$this->logger->error( $message );
	}

	/**
	 * Get Resend settings.
	 *
	 * @return array<array-key, mixed>
	 */
	protected function getSettings(): array {
		$default_settings = array(
			'api_key'    => '',
			'from_email' => '',
			'from_name'  => '',
		);

		$settings = (array) get_option( 'resend_settings', $default_settings );

		return wp_parse_args( $settings, $default_settings );
	}
}
