=== Send Emails with Resend ===
Contributors:      cloudcatch, dkjensen
Tags:              email, smtp, mail, resend, api
Tested up to:      7.2
Stable tag:        0.0.0-development
License:           GPLv2 or later
License URI:       http://www.gnu.org/licenses/gpl-2.0.html
Requires PHP:      8.1
Requires at least: 6.0.0

Send WordPress email through Resend. Routes wp_mail, password resets, and form messages with your API key and verified domain.

== Description ==

Send Emails with Resend delivers WordPress email through the [Resend](https://resend.com) API. After you add an API key and a from address on a verified domain, the plugin sends mail that WordPress would otherwise hand to the server's default mailer.

That includes password resets, new user notices, comment notifications, WooCommerce order email, and messages from contact form plugins that call `wp_mail()`. You do not need SMTP host, port, or mailbox credentials.

Works with mail sent through `wp_mail()`, including messages from WooCommerce, Contact Form 7, and Gravity Forms.

= Why send WordPress email with Resend =

* **Uses the mail WordPress already sends.** The plugin hooks into PHPMailer, so existing plugins and themes keep calling `wp_mail()`.
* **No SMTP setup.** Delivery goes through the Resend API with your API key.
* **A from address you control.** Set the from email and optional from name in Settings. The from email must use a domain you have verified in Resend.
* **Keeps the message intact.** To, CC, BCC, Reply-To, subject, HTML or plain text, and file attachments are passed through to Resend.
* **Test before you rely on it.** Send a test email from the settings page and confirm it arrives.
* **Logs delivery errors.** Failed sends are written to `wp-content/uploads/resend/resend.log`.
* **WP-CLI test send.** Run `wp resend send-test` to send a test message to the site admin email.
* **Avoids library conflicts.** Bundled dependencies are namespaced, so they do not collide with other plugins that ship the same libraries.

= What you need =

* A [Resend account](https://resend.com)
* A verified sending domain in Resend
* A Resend API key
* WordPress 6.0 or later and PHP 8.1 or later

= Attribution =

This plugin uses the Resend API. It is not affiliated with, endorsed by, or sponsored by Resend.

== Installation ==

1. Create a [Resend account](https://resend.com), verify the domain you will send from, and create an [API key](https://resend.com/api-keys).
1. In WordPress, go to Plugins, Add New, search for **Send Emails with Resend**, and install it. You can also upload the plugin folder to `/wp-content/plugins/send-emails-with-resend`.
1. Activate the plugin.
1. Go to **Settings → Resend**.
1. Enter your API key, the from email on your verified domain, and an optional from name. Save the settings.
1. Send a test email from the same page and confirm it arrives.

== Frequently Asked Questions ==

= Do I need a Resend account? =

Yes. The plugin sends mail through Resend, so you need a Resend account, a verified sending domain, and an API key.

= How do I configure the plugin? =

After activation, go to **Settings → Resend**. Enter your API key, the from email, and an optional from name. The from email domain must match a domain you have verified in Resend. Then send a test email from that page.

= Which emails does the plugin send? =

Any email WordPress sends through PHPMailer, including `wp_mail()`. That covers core mail such as password resets, plus mail from plugins and themes that use the same path. Examples include WooCommerce order email, Contact Form 7 notifications, and Gravity Forms notifications.

= What happens to my current email setup? =

Once the plugin is active and configured, outgoing mail is sent with the Resend API instead of the server's default mailer. Deactivate the plugin to return to the previous mail behavior.

= Can I use this with another email plugin? =

Use one plugin to send site mail. This plugin replaces PHPMailer, so another SMTP or mailer plugin that also takes over sending can conflict with it.

= Does it support attachments, CC, BCC, and Reply-To? =

Yes. Recipients, CC, BCC, Reply-To, and file attachments from the original message are sent to Resend. Plain text messages are sent as HTML.

= How do I send a test email? =

Open **Settings → Resend**, enter an address, and click **Send Test Email**. If WP-CLI is available, `wp resend send-test` sends a test message to the site admin email.

= Where are errors logged? =

Send failures are logged to `wp-content/uploads/resend/resend.log`. Check that file, your from address, domain verification, and API key if a message does not send.

= Is my API key stored securely? =

The API key is saved in the WordPress options table and shown as a password field on the settings page. Limit admin access, and do not share the key.

= What happens if I deactivate the plugin? =

WordPress goes back to its previous mail method. Mail already accepted by Resend is not recalled.

== External services ==

This plugin sends your site's email through the Resend API. A Resend account is required.

When WordPress sends an email, and when you send a test email from the settings page or with `wp resend send-test`, the plugin sends Resend the API key, from name and email, recipient addresses, CC and BCC addresses, Reply-To addresses, subject, message body, and any file attachments. Resend uses that data to deliver the message.

This service is provided by Resend: [Terms of Service](https://resend.com/legal/terms-of-service), [Privacy Policy](https://resend.com/legal/privacy-policy).

== Screenshots ==

1. Settings page with the API key, from email, from name, and a test email.

== Changelog ==

= 1.3.1 =
* Compatibility with WP 7.2

= 1.3.0 =
* Feature: Vendor dependencies are now scoped using Strauss to prevent class conflicts with other plugins sharing the same libraries

= 1.2.0 =

* Fix: reply-to to go to admin email
* Feature: update resend library to 1.1.0

= 1.1.0 =

* Compatibility with WP 6.7

= 1.0.0 =

* Initial release
