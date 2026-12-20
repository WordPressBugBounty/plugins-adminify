<?php
/**
 * Chat history as one JSON file per user, so conversations follow them across devices.
 * Stored under a protected uploads dir with a salted filename, read only via the REST route.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\AiAssistant
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\AiAssistant\Services;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

/**
 * Per-user conversation store.
 */
class HistoryStore
{
	/** Directory under uploads/adminify/ (Uploads). */
	const SUBDIR = 'ai/history';

	/** Where it was, under uploads/: moved on first use. */
	const LEGACY = 'adminify-ai/history';

	/** Caps to keep a file small and a runaway client in check. */
	const MAX_CONVERSATIONS = 50;
	const MAX_MESSAGES      = 400;
	const MAX_TITLE         = 120;
	const MAX_CONTENT       = 8000;

	/**
	 * Load a user's conversations, newest first.
	 *
	 * @param int $user_id
	 * @return array<int,array<string,mixed>>
	 */
	public static function load(int $user_id): array
	{
		$file = self::file_for($user_id);
		if ('' === $file || !file_exists($file)) {
			return [];
		}
		$raw  = (string) file_get_contents($file);
		$data = json_decode($raw, true);
		if (!is_array($data)) {
			return [];
		}
		$out = [];
		foreach ($data as $conv) {
			$clean = self::sanitize_conversation($conv);
			if (null !== $clean) {
				$out[] = $clean;
			}
		}
		usort($out, static fn($a, $b) => $b['updatedAt'] <=> $a['updatedAt']);
		return array_slice($out, 0, self::MAX_CONVERSATIONS);
	}

	/**
	 * Persist a user's conversations, merged by id (newest updatedAt wins) with what is on disk.
	 * `$deleted` stops the merge resurrecting removed ids; `$replace` writes the list verbatim.
	 *
	 * @param int                              $user_id
	 * @param array<int,array<string,mixed>>   $conversations
	 * @param array<int,string>                $deleted  Ids to drop after merge.
	 * @param bool                             $replace  Wholesale replace, no merge.
	 * @return array<int,array<string,mixed>>|\WP_Error
	 */
	public static function save(int $user_id, array $conversations, array $deleted = [], bool $replace = false)
	{
		// Cap the list before sanitizing; the client sends newest first, so keep the head.
		if (count($conversations) > self::MAX_CONVERSATIONS) {
			$conversations = array_slice($conversations, 0, self::MAX_CONVERSATIONS);
		}

		// Sanitize the incoming list, keyed by id.
		$incoming = [];
		foreach ($conversations as $conv) {
			$c = self::sanitize_conversation($conv);
			if (null !== $c) {
				$incoming[$c['id']] = $c;
			}
		}

		$dir = self::ensure_dir();
		if ('' === $dir) {
			return new \WP_Error('ai_history_dir', __('Could not create the history directory.', 'adminify'), ['status' => 500]);
		}
		$file = self::file_for($user_id);
		if ('' === $file) {
			return new \WP_Error('ai_history_dir', __('Could not resolve the history file.', 'adminify'), ['status' => 500]);
		}

		// Lock so concurrent saves for one user cannot lose each other's merged conversations.
		$lock = @fopen($file . '.lock', 'c'); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- flock() needs a real file handle
		if ($lock) {
			@flock($lock, LOCK_EX);
		}

		try {
			if ($replace) {
				$merged = $incoming;
			} else {
				// Read the CURRENT on-disk list (inside the lock), then upsert the
				// incoming (newer wins on ties).
				$merged = [];
				foreach (self::load($user_id) as $c) {
					$merged[$c['id']] = $c;
				}
				foreach ($incoming as $id => $c) {
					$existing = $merged[$id] ?? null;
					if (null === $existing || (float) $c['updatedAt'] >= (float) $existing['updatedAt']) {
						$merged[$id] = $c;
					}
				}
				// Apply this client's tombstones.
				foreach ($deleted as $del) {
					if (is_scalar($del)) {
						unset($merged[substr(sanitize_text_field((string) $del), 0, 64)]);
					}
				}
			}

			$clean = array_values($merged);
			usort($clean, static fn($a, $b) => $b['updatedAt'] <=> $a['updatedAt']);
			$clean = array_slice($clean, 0, self::MAX_CONVERSATIONS);

			$json = wp_json_encode($clean);
			if (false === $json) {
				return new \WP_Error('ai_history_encode', __('Could not encode history.', 'adminify'), ['status' => 500]);
			}

			// Write a temp file and rename it, so readers never see a half-written file.
			$tmp = $file . '.' . wp_generate_password(6, false) . '.tmp';
			if (false === file_put_contents($tmp, $json)) {
				wp_delete_file($tmp);
				return new \WP_Error('ai_history_write', __('Could not write history.', 'adminify'), ['status' => 500]);
			}
			if (!@rename($tmp, $file)) { // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- atomic replace under the lock
				wp_delete_file($tmp);
				return new \WP_Error('ai_history_write', __('Could not save history.', 'adminify'), ['status' => 500]);
			}
		} finally {
			if ($lock) {
				@flock($lock, LOCK_UN);
				@fclose($lock); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- closes the flock() handle
			}
		}

		return $clean;
	}

	/**
	 * Delete a user's history file entirely.
	 *
	 * @param int $user_id
	 */
	public static function clear(int $user_id): void
	{
		$file = self::file_for($user_id);
		if ('' !== $file && file_exists($file)) {
			wp_delete_file($file);
		}
	}

	/** On uninstall: every site's history, where it is and where it was, and the filename secret. */
	public static function uninstall(): void
	{
		// Options and uploads are per site; Freemius fires after_uninstall once.
		if (is_multisite()) {
			foreach (get_sites(['fields' => 'ids', 'number' => 0]) as $blog_id) {
				switch_to_blog((int) $blog_id);
				self::forget();
				restore_current_blog();
			}
			return;
		}
		self::forget();
	}

	private static function forget(): void
	{
		delete_option('adminify_ai_history_key');

		$uploads = wp_upload_dir();
		if (empty($uploads['basedir'])) {
			return;
		}
		$base = trailingslashit($uploads['basedir']);
		// Not base_dir(): that would create the folder being removed.
		\PXLBSAdminify\Inc\Admin\Shared\Uploads::remove($base . \PXLBSAdminify\Inc\Admin\Shared\Uploads::ROOT . '/' . dirname(self::SUBDIR));
		\PXLBSAdminify\Inc\Admin\Shared\Uploads::remove($base . dirname(self::LEGACY));
	}

	/** uploads/adminify/ai/history, created + protected on first use. */
	private static function base_dir(): string
	{
		return \PXLBSAdminify\Inc\Admin\Shared\Uploads::dir(self::SUBDIR, self::LEGACY);
	}

	private static function ensure_dir(): string
	{
		$dir = self::base_dir();
		if ('' === $dir) {
			return '';
		}
		if (!is_dir($dir) && !wp_mkdir_p($dir)) {
			return '';
		}
		// Block direct web access (Apache) and directory listing everywhere.
		$htaccess = $dir . '/.htaccess';
		if (!file_exists($htaccess)) {
			@file_put_contents($htaccess, "Require all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
		}
		$index = $dir . '/index.php';
		if (!file_exists($index)) {
			@file_put_contents($index, "<?php\n// Silence is golden.\n");
		}
		return $dir;
	}

	/**
	 * A per-install random secret for unguessable filenames.
	 * Not wp_salt(): rotating salts would rename every file and orphan all history.
	 */
	private static function secret(): string
	{
		$key = get_option('adminify_ai_history_key');
		if (!is_string($key) || strlen($key) < 32) {
			$key = wp_generate_password(64, false, false);
			add_option('adminify_ai_history_key', $key, '', false);
		}
		return $key;
	}

	/**
	 * Unguessable per-user filename in the protected dir.
	 * On nginx the .htaccess is ignored, so this secret-derived name is the only barrier.
	 */
	private static function file_for(int $user_id): string
	{
		if ($user_id <= 0) {
			return '';
		}
		$dir = self::base_dir();
		if ('' === $dir) {
			return '';
		}
		// 24 hex chars (96 bits) off the secret-keyed hash — short but still
		// unguessable without the per-install secret.
		$name = substr(hash('sha256', $user_id . '|' . self::secret()), 0, 24) . '.adminifyai';
		return $dir . '/' . $name;
	}

	/**
	 * Validate + normalize one conversation. Returns null if unusable.
	 *
	 * @param mixed $conv
	 * @return array<string,mixed>|null
	 */
	private static function sanitize_conversation($conv): ?array
	{
		if (!is_array($conv) || empty($conv['id']) || !is_scalar($conv['id'])) {
			return null;
		}
		$messages = [];
		if (isset($conv['messages']) && is_array($conv['messages'])) {
			foreach ($conv['messages'] as $m) {
				if (!is_array($m) || !isset($m['role'], $m['content'])) {
					continue;
				}
				$role = (string) $m['role'];
				if (!in_array($role, ['user', 'assistant'], true) || !is_scalar($m['content'])) {
					continue;
				}
				$content = sanitize_textarea_field((string) $m['content']);
				if ('' === trim($content)) {
					continue;
				}
				$entry = [
					'role'    => $role,
					'content' => mb_substr($content, 0, self::MAX_CONTENT),
				];
				if (isset($m['took']) && is_numeric($m['took'])) {
					$entry['took'] = (float) $m['took'];
				}
				$messages[] = $entry;
				if (count($messages) >= self::MAX_MESSAGES) {
					break;
				}
			}
		}

		// Millisecond epoch overflows a 32-bit int; keep it numeric via `+ 0`
		// (int on 64-bit, float on 32-bit) and use a float `now` fallback.
		$now = round(microtime(true) * 1000);
		return [
			'id'        => substr(sanitize_text_field((string) $conv['id']), 0, 64),
			'title'     => mb_substr(sanitize_text_field((string) ($conv['title'] ?? '')), 0, self::MAX_TITLE),
			'createdAt' => isset($conv['createdAt']) && is_numeric($conv['createdAt']) ? $conv['createdAt'] + 0 : $now,
			'updatedAt' => isset($conv['updatedAt']) && is_numeric($conv['updatedAt']) ? $conv['updatedAt'] + 0 : $now,
			'messages'  => $messages,
		];
	}
}
