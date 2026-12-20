<?php
/**
 * A page this plugin shows when the site itself cannot.
 *
 * @package PXLBSAdminify\Inc\Admin\Shared
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Shared;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A standalone error-style page: one card with a logo, heading, text and buttons.
 * Must work with no WordPress loaded (the db-error drop-in), so everything is inline.
 */
final class PlainPage {

	/**
	 * The whole page; every `$parts` value is used as given, so callers escape first.
	 *
	 * @param array{title:string,logo?:string,body?:string,buttons?:string,lang?:string} $parts Escaped markup.
	 * @return string
	 */
	public static function html( array $parts ): string {
		$title   = (string) ( $parts['title'] ?? '' );
		$logo    = (string) ( $parts['logo'] ?? '' );
		$body    = (string) ( $parts['body'] ?? '' );
		$buttons = (string) ( $parts['buttons'] ?? '' );
		$lang    = (string) ( $parts['lang'] ?? 'en' );

		$picture = '' !== $logo ? '<img class="logo" src="' . $logo . '" alt="">' : '';

		return '<!doctype html>
<html lang="' . $lang . '">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>' . $title . '</title>
<style>
' . self::styles() . '</style>
</head>
<body>
<main>' . $picture . '
<h1>' . $title . '</h1>
' . $body . $buttons . '
</main>
</body>
</html>';
	}

	/**
	 * The stylesheet, which follows whatever the reader's device is set to.
	 *
	 * @return string
	 */
	public static function styles(): string {
		return '	:root { color-scheme: light dark; --pxlbsadminify-ink: #1d2327; --pxlbsadminify-faint: #646970; --pxlbsadminify-page: #f6f7f7; --pxlbsadminify-card: #fff; --pxlbsadminify-line: #dcdcde; --pxlbsadminify-accent: #2271b1; }
	@media (prefers-color-scheme: dark) {
		:root { --pxlbsadminify-ink: #f0f0f1; --pxlbsadminify-faint: #a7aaad; --pxlbsadminify-page: #16181a; --pxlbsadminify-card: #1e2124; --pxlbsadminify-line: #32373c; --pxlbsadminify-accent: #72aee6; }
	}
	* { box-sizing: border-box; }
	body { background: var(--pxlbsadminify-page); color: var(--pxlbsadminify-ink); display: flex; font: 16px/1.6 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; margin: 0; min-height: 100vh; padding: 24px; }
	main { background: var(--pxlbsadminify-card); border: 1px solid var(--pxlbsadminify-line); border-radius: 10px; margin: auto; max-width: 520px; padding: 40px; text-align: center; }
	.logo { height: auto; margin-bottom: 20px; max-height: 64px; max-width: 220px; }
	h1 { font-size: 24px; line-height: 1.3; margin: 0 0 12px; }
	p { color: var(--pxlbsadminify-faint); margin: 0 0 12px; }
	.button { background: var(--pxlbsadminify-accent); border-radius: 6px; color: #fff; display: inline-block; margin-top: 8px; padding: 10px 18px; text-decoration: none; }
';
	}

	/**
	 * A button, or nothing when there is nowhere to send anybody.
	 *
	 * @param string $url   Already escaped.
	 * @param string $label Already escaped.
	 * @return string
	 */
	public static function button( string $url, string $label ): string {
		return '' !== $url && '' !== $label ? '<p><a class="button" href="' . $url . '">' . $label . '</a></p>' : '';
	}

	/**
	 * Somebody's own words as paragraphs: blank lines separate them, and
	 * nothing in them is markup.
	 *
	 * @param string $message What was typed.
	 * @return string
	 */
	public static function paragraphs( string $message ): string {
		$out = '';

		foreach ( preg_split( '/\R{2,}/', trim( $message ) ) ?: array() as $part ) {
			$part = trim( $part );
			if ( '' !== $part ) {
				$out .= '<p>' . nl2br( esc_html( $part ) ) . '</p>' . "\n";
			}
		}

		return $out;
	}

	/**
	 * An address or a web address, as something a link can point at.
	 *
	 * @param string $contact What was typed.
	 * @return string
	 */
	public static function link( string $contact ): string {
		$contact = trim( $contact );

		if ( '' === $contact || preg_match( '#^(https?:|mailto:|/)#i', $contact ) ) {
			return $contact;
		}

		return is_email( $contact ) ? 'mailto:' . $contact : 'https://' . $contact;
	}
}
