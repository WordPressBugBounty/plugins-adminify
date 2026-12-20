<?php
/**
 * Canonical tools/call result envelope.
 * Undo hints are mirrored into content[0].text, since most clients only pass that to the model.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\MCP\Server
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\MCP\Server;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

/**
 * Envelope helpers.
 */
class Envelope
{
	/**
	 * A success envelope.
	 *
	 * @param string              $summary Human-readable text.
	 * @param array<string,mixed> $struct  Structured payload.
	 * @param array<string,mixed>|null $undo Optional undo descriptor.
	 * @return array<string,mixed>
	 */
	public static function success(string $summary, array $struct = [], ?array $undo = null): array
	{
		$text = $summary;

		if ($undo && !empty($undo['token'])) {
			$hours = isset($undo['ttl_hours']) ? (int) $undo['ttl_hours'] : 72;
			$text .= sprintf(
				' Undo token: %s (%dh, pass to mcp_undo_last_operation to reverse).',
				$undo['token'],
				$hours
			);
			$struct['undo_available']   = true;
			$struct['undo_token']       = $undo['token'];
			$struct['undo_expires_at']  = $undo['expires_at'] ?? null;
			$struct['undo_ttl_hours']   = $hours;
			$struct['undo_summary']     = $undo['summary'] ?? '';
		}

		return [
			'isError'           => false,
			'content'           => [['type' => 'text', 'text' => $text]],
			'structuredContent' => $struct ?: new \stdClass(),
		];
	}

	/**
	 * An error envelope.
	 *
	 * @param string              $code
	 * @param string              $message
	 * @param array<string,mixed> $extra
	 * @return array<string,mixed>
	 */
	public static function error(string $code, string $message, array $extra = []): array
	{
		return [
			'isError'           => true,
			'content'           => [['type' => 'text', 'text' => $code . ': ' . $message]],
			'structuredContent' => array_merge(['error' => $code, 'message' => $message], $extra),
		];
	}

	/**
	 * Whether a value is already a well-formed envelope.
	 *
	 * @param mixed $value
	 */
	public static function is_envelope($value): bool
	{
		return is_array($value)
			&& array_key_exists('isError', $value)
			&& isset($value['content'])
			&& is_array($value['content']);
	}
}
