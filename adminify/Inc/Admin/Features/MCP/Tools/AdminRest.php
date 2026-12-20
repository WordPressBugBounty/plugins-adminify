<?php
/**
 * Tools that act through the panel's own REST routes: the request, its error, and an undo
 * that replays the requests putting things back.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\MCP\Tools
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\MCP\Tools;

use PXLBSAdminify\Inc\Admin\Features\MCP\Server\Envelope;
use PXLBSAdminify\Inc\Admin\Features\MCP\Server\UndoStore;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

/**
 * Internal REST requests, as the signed-in user, so each route's own checks apply.
 */
class AdminRest
{
	/** A request to /adminify/v2<route>. */
	public static function request(string $method, string $route, array $body = []): \WP_REST_Response
	{
		$request = new \WP_REST_Request($method, '/adminify/v2' . $route);
		if ('GET' !== $method) {
			$request->set_header('Content-Type', 'application/json');
			$request->set_body((string) wp_json_encode($body ?: new \stdClass()));
		}
		return rest_ensure_response(rest_do_request($request));
	}

	public static function error(\WP_REST_Response $response): array
	{
		$data = (array) $response->get_data();
		// A module's routes exist only while it is on: say so, rather than "No route was found".
		if ('rest_no_route' === ($data['code'] ?? '')) {
			return Envelope::error('module_off', 'The Adminify module this tool needs is switched off. Turn it on with adminify_toggle_module (see adminify_list_modules), then try again.');
		}
		return Envelope::error((string) ($data['code'] ?? 'request_failed'), (string) ($data['message'] ?? 'The request failed.'));
	}

	/**
	 * An undo token that, used, sends these requests in order.
	 *
	 * @param array<int,array{0:string,1:string,2?:array}> $requests [method, route, body].
	 */
	public static function undo(string $op, string $summary, array $requests): array
	{
		return UndoStore::store([
			'op'           => $op,
			'summary'      => $summary,
			'target'       => [],
			'pre_op_state' => ['requests' => $requests],
		]);
	}

	/** Send an undo snapshot's requests; false at the first that fails. */
	public static function replay(array $snapshot): bool
	{
		$requests = (array) ($snapshot['pre_op_state']['requests'] ?? []);
		foreach ($requests as $request) {
			if (self::request((string) $request[0], (string) $request[1], (array) ($request[2] ?? []))->is_error()) {
				return false;
			}
		}
		return (bool) $requests;
	}
}
