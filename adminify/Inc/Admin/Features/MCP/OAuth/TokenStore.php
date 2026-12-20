<?php
/**
 * OAuth 2.1 token, client and auth-code storage; tokens and secrets are kept only as hashes.
 * Auth codes live in a table, not transients, so an object cache cannot evict them mid-flow.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\MCP\OAuth
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\MCP\OAuth;

use PXLBSAdminify\Inc\Admin\Features\MCP\Settings;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

/**
 * OAuth data store.
 */
class TokenStore
{
	/** Refresh-token lifetime (30 days). */
	const REFRESH_TOKEN_TTL = 2592000;

	/** Authorization-code lifetime (10 minutes). */
	const AUTH_CODE_TTL = 600;

	/** Days a registered client that holds no token is kept. */
	const IDLE_CLIENT_DAYS = 30;

	// Table names

	public static function tokens_table(): string
	{
		global $wpdb;
		return $wpdb->prefix . 'pxlbsadminify_mcp_oauth_tokens';
	}

	public static function clients_table(): string
	{
		global $wpdb;
		return $wpdb->prefix . 'pxlbsadminify_mcp_oauth_clients';
	}

	public static function auth_codes_table(): string
	{
		global $wpdb;
		return $wpdb->prefix . 'pxlbsadminify_mcp_oauth_auth_codes';
	}

	/** Create the three OAuth tables. */
	public static function create_tables(): void
	{
		global $wpdb;
		$collate = $wpdb->get_charset_collate();
		$tokens  = self::tokens_table();
		$clients = self::clients_table();
		$codes   = self::auth_codes_table();

		$sql = [];

		$sql[] = "CREATE TABLE {$tokens} (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			token_hash varchar(64) NOT NULL,
			token_type varchar(20) NOT NULL,
			client_id varchar(255) NOT NULL,
			user_id bigint(20) NOT NULL,
			scope varchar(255) DEFAULT '',
			expires_at datetime NOT NULL,
			created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
			revoked tinyint(1) DEFAULT 0 NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY token_hash (token_hash),
			KEY client_id (client_id),
			KEY user_id (user_id),
			KEY expires_at (expires_at)
		) {$collate};";

		$sql[] = "CREATE TABLE {$clients} (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			client_id varchar(255) NOT NULL,
			client_secret_hash varchar(64) DEFAULT NULL,
			client_name varchar(255) NOT NULL,
			redirect_uris text NOT NULL,
			grant_types varchar(255) DEFAULT 'authorization_code' NOT NULL,
			token_endpoint_auth_method varchar(50) DEFAULT 'none' NOT NULL,
			created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY client_id (client_id)
		) {$collate};";

		$sql[] = "CREATE TABLE {$codes} (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			code_hash varchar(64) NOT NULL,
			user_id bigint(20) NOT NULL,
			client_id varchar(255) NOT NULL,
			redirect_uri text NOT NULL,
			code_challenge varchar(255) NOT NULL,
			code_challenge_method varchar(10) NOT NULL DEFAULT 'S256',
			scope varchar(255) DEFAULT '',
			used tinyint(1) DEFAULT 0 NOT NULL,
			expires_at datetime NOT NULL,
			created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY code_hash (code_hash),
			KEY expires_at (expires_at)
		) {$collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		foreach ($sql as $statement) {
			dbDelta($statement);
		}
	}

	// Tokens

	private static function hash(string $raw): string
	{
		return hash('sha256', $raw);
	}

	/**
	 * Mint an access + refresh token pair for a user/client/scope, returning
	 * the token-endpoint response array.
	 *
	 * @return array<string,mixed>
	 */
	public static function create_token_pair(string $client_id, int $user_id, string $scope): array
	{
		$access  = bin2hex(random_bytes(32));
		$refresh = bin2hex(random_bytes(32));
		$ttl     = Settings::access_token_ttl();

		self::store_token($access, 'access', $client_id, $user_id, $scope, $ttl);
		self::store_token($refresh, 'refresh', $client_id, $user_id, $scope, self::REFRESH_TOKEN_TTL);

		return [
			'access_token'  => $access,
			'token_type'    => 'Bearer',
			'expires_in'    => $ttl,
			'refresh_token' => $refresh,
			'scope'         => $scope,
		];
	}

	private static function store_token(string $raw, string $type, string $client_id, int $user_id, string $scope, int $ttl): void
	{
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom OAuth table.
		$wpdb->insert(
			self::tokens_table(),
			[
				'token_hash' => self::hash($raw),
				'token_type' => $type,
				'client_id'  => $client_id,
				'user_id'    => $user_id,
				'scope'      => $scope,
				'expires_at' => gmdate('Y-m-d H:i:s', time() + $ttl),
				// UTC from PHP, as expires_at: the column default is the database server's own zone.
				'created_at' => gmdate('Y-m-d H:i:s'),
			],
			['%s', '%s', '%s', '%d', '%s', '%s', '%s']
		);
	}

	/**
	 * Validate an access token, returning its row or false.
	 *
	 * @return array<string,mixed>|false
	 */
	public static function validate_token(string $raw)
	{
		global $wpdb;
		$table = self::tokens_table();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM %i WHERE token_hash = %s AND token_type = 'access' AND revoked = 0 AND expires_at > %s",
				$table,
				self::hash($raw),
				gmdate('Y-m-d H:i:s')
			),
			ARRAY_A
		);
		// phpcs:enable
		return $row ?: false;
	}

	/**
	 * Consume a refresh token (rotation: the old one is revoked), returning its
	 * row or false.
	 *
	 * @return array<string,mixed>|false
	 */
	public static function consume_refresh_token(string $raw)
	{
		global $wpdb;
		$table = self::tokens_table();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM %i WHERE token_hash = %s AND token_type = 'refresh' AND revoked = 0 AND expires_at > %s",
				$table,
				self::hash($raw),
				gmdate('Y-m-d H:i:s')
			),
			ARRAY_A
		);
		if ($row) {
			$wpdb->update(self::tokens_table(), ['revoked' => 1], ['id' => (int) $row['id']], ['%d'], ['%d']);
		}
		// phpcs:enable
		return $row ?: false;
	}

	// Clients (Dynamic Client Registration, RFC 7591)

	/**
	 * Register a client from a DCR request body.
	 *
	 * @param array<string,mixed> $body
	 * @return array<string,mixed>|\WP_Error
	 */
	public static function register_client(array $body)
	{
		global $wpdb;

		$redirect_uris = [];
		if (!empty($body['redirect_uris']) && is_array($body['redirect_uris'])) {
			foreach ($body['redirect_uris'] as $uri) {
				$redirect_uris[] = sanitize_url((string) $uri);
			}
		}

		$client_name  = isset($body['client_name']) ? sanitize_text_field((string) $body['client_name']) : 'MCP Client';
		$grant_types  = !empty($body['grant_types']) && is_array($body['grant_types'])
			? implode(' ', array_map('sanitize_text_field', $body['grant_types']))
			: 'authorization_code';
		$auth_method  = (isset($body['token_endpoint_auth_method']) && 'client_secret_post' === $body['token_endpoint_auth_method'])
			? 'client_secret_post'
			: 'none';

		$client_id     = 'amcp_' . bin2hex(random_bytes(16));
		$client_secret = null;
		$secret_hash   = null;
		if ('client_secret_post' === $auth_method) {
			$client_secret = bin2hex(random_bytes(32));
			$secret_hash   = self::hash($client_secret);
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom OAuth table.
		$inserted = $wpdb->insert(
			self::clients_table(),
			[
				'client_id'                  => $client_id,
				'client_secret_hash'         => $secret_hash,
				'client_name'                => $client_name,
				'redirect_uris'              => wp_json_encode($redirect_uris),
				'grant_types'                => $grant_types,
				'token_endpoint_auth_method' => $auth_method,
				'created_at'                 => gmdate('Y-m-d H:i:s'),
			],
			['%s', '%s', '%s', '%s', '%s', '%s', '%s']
		);

		if (false === $inserted) {
			return new \WP_Error('pxlbsadminify_mcp_register_failed', 'Could not persist client.');
		}

		$response = [
			'client_id'                  => $client_id,
			'client_name'                => $client_name,
			'redirect_uris'              => $redirect_uris,
			'grant_types'                => explode(' ', $grant_types),
			'token_endpoint_auth_method' => $auth_method,
			'response_types'             => ['code'],
			'client_id_issued_at'        => time(),
		];
		if (null !== $client_secret) {
			$response['client_secret'] = $client_secret;
		}

		return $response;
	}

	/**
	 * Look up a client by id: a registered row first, then a static client
	 * configured in settings.
	 *
	 * @return array<string,mixed>|null
	 */
	public static function get_client(string $client_id)
	{
		global $wpdb;
		$table = self::clients_table();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row($wpdb->prepare("SELECT * FROM %i WHERE client_id = %s", $table, $client_id), ARRAY_A);
		// phpcs:enable
		if ($row) {
			$row['redirect_uris'] = json_decode((string) $row['redirect_uris'], true) ?: [];
			$row['is_static']     = false;
			return $row;
		}

		// Fallback: static client configured in settings.
		$static_id = (string) Settings::get('oauth_client_id', '');
		if ('' !== $static_id && hash_equals($static_id, $client_id)) {
			$secret = (string) Settings::get('oauth_client_secret', '');
			return [
				'client_id'                  => $static_id,
				'client_secret_hash'         => '' !== $secret ? self::hash($secret) : null,
				'client_name'                => get_bloginfo('name') . ' (static)',
				'redirect_uris'              => [],
				'grant_types'                => 'authorization_code',
				'token_endpoint_auth_method' => '' !== $secret ? 'client_secret_post' : 'none',
				'is_static'                  => true,
			];
		}

		return null;
	}

	// Authorization codes

	/**
	 * Store an authorization code payload.
	 *
	 * @param array{user_id:int,client_id:string,redirect_uri:string,code_challenge:string,code_challenge_method:string,scope:string} $data
	 */
	public static function store_auth_code(string $code, array $data): void
	{
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom OAuth table.
		$wpdb->insert(
			self::auth_codes_table(),
			[
				'code_hash'             => self::hash($code),
				'user_id'               => (int) $data['user_id'],
				'client_id'             => (string) $data['client_id'],
				'redirect_uri'          => (string) $data['redirect_uri'],
				'code_challenge'        => (string) $data['code_challenge'],
				'code_challenge_method' => (string) $data['code_challenge_method'],
				'scope'                 => (string) $data['scope'],
				'expires_at'            => gmdate('Y-m-d H:i:s', time() + self::AUTH_CODE_TTL),
				'created_at'            => gmdate('Y-m-d H:i:s'),
			],
			['%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s']
		);
	}

	/**
	 * Atomically consume an authorization code (single-use, race-safe).
	 *
	 * @return array<string,mixed>|null
	 */
	public static function consume_auth_code(string $code)
	{
		global $wpdb;
		$table = self::auth_codes_table();
		$hash  = self::hash($code);
		$now   = gmdate('Y-m-d H:i:s');

		// Only the request whose UPDATE affects one row may read the payload.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$affected = $wpdb->query(
			$wpdb->prepare("UPDATE %i SET used = 1 WHERE code_hash = %s AND used = 0 AND expires_at > %s", $table, $hash, $now)
		);
		$row = 1 === (int) $affected
			? $wpdb->get_row($wpdb->prepare("SELECT * FROM %i WHERE code_hash = %s", $table, $hash), ARRAY_A)
			: null;
		// phpcs:enable
		return $row ?: null;
	}

	/**
	 * Registered clients with their live token stats, newest first — the
	 * "connected MCP clients" list.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function connected_clients(): array
	{
		global $wpdb;
		$clients = self::clients_table();
		$tokens  = self::tokens_table();
		$now     = gmdate('Y-m-d H:i:s');

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT c.client_id, c.client_name, c.token_endpoint_auth_method, c.created_at,
					(SELECT COUNT(*) FROM %i t WHERE t.client_id = c.client_id AND t.token_type = 'access' AND t.revoked = 0 AND t.expires_at > %s) AS active_tokens,
					(SELECT MAX(t2.created_at) FROM %i t2 WHERE t2.client_id = c.client_id) AS last_seen,
					(SELECT t3.user_id FROM %i t3 WHERE t3.client_id = c.client_id ORDER BY t3.created_at DESC LIMIT 1) AS user_id
				FROM %i c
				ORDER BY c.created_at DESC",
				$tokens,
				$now,
				$tokens,
				$tokens,
				$clients
			),
			ARRAY_A
		);
		// phpcs:enable

		$out = [];
		foreach ((array) $rows as $row) {
			$user_id = (int) ($row['user_id'] ?? 0);
			$user    = $user_id ? get_userdata($user_id) : null;
			$out[]   = [
				'client_id'     => (string) $row['client_id'],
				'client_name'   => (string) $row['client_name'],
				'auth_method'   => (string) $row['token_endpoint_auth_method'],
				'connected_at'  => gmdate('c', (int) strtotime($row['created_at'] . ' UTC')),
				'last_seen'     => $row['last_seen'] ? gmdate('c', (int) strtotime($row['last_seen'] . ' UTC')) : '',
				'active_tokens' => (int) $row['active_tokens'],
				'user'          => $user ? $user->display_name : '',
			];
		}
		return $out;
	}

	// Maintenance

	/** Delete expired/revoked tokens, used/expired codes, and old clients left with no token. */
	public static function cleanup_expired(): void
	{
		global $wpdb;
		$tokens  = self::tokens_table();
		$codes   = self::auth_codes_table();
		$clients = self::clients_table();
		$now     = gmdate('Y-m-d H:i:s');
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query($wpdb->prepare("DELETE FROM %i WHERE revoked = 1 OR expires_at < %s", $tokens, $now));
		$wpdb->query($wpdb->prepare("DELETE FROM %i WHERE used = 1 OR expires_at < %s", $codes, $now));
		// After the token delete above: a client whose last refresh token expired goes too. Anyone may register one.
		$wpdb->query($wpdb->prepare("DELETE FROM %i WHERE created_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL %d DAY) AND client_id NOT IN (SELECT client_id FROM %i)", $clients, self::IDLE_CLIENT_DAYS, $tokens));
		// phpcs:enable
	}

	/**
	 * Soft-revoke every active token. Returns the count revoked.
	 */
	public static function revoke_all_tokens(): int
	{
		global $wpdb;
		$table = self::tokens_table();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (int) $wpdb->query($wpdb->prepare("UPDATE %i SET revoked = 1 WHERE revoked = 0", $table));
		// phpcs:enable
	}

	/**
	 * Hard-wipe all OAuth state (clients, tokens, auth codes). Returns counts.
	 *
	 * @return array{clients:int,tokens:int,auth_codes:int,static_creds_cleared:int}
	 */
	public static function reset_all_oauth_state(): array
	{
		global $wpdb;
		$tokens  = self::tokens_table();
		$clients = self::clients_table();
		$codes   = self::auth_codes_table();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$t = (int) $wpdb->query($wpdb->prepare("DELETE FROM %i", $tokens));
		$c = (int) $wpdb->query($wpdb->prepare("DELETE FROM %i", $clients));
		$a = (int) $wpdb->query($wpdb->prepare("DELETE FROM %i", $codes));
		// phpcs:enable

		$cleared = 0;
		if ('' !== (string) Settings::get('oauth_client_id', '') || '' !== (string) Settings::get('oauth_client_secret', '')) {
			Settings::update(['oauth_client_id' => '', 'oauth_client_secret' => '']);
			$cleared = 1;
		}

		return ['clients' => $c, 'tokens' => $t, 'auth_codes' => $a, 'static_creds_cleared' => $cleared];
	}
}
