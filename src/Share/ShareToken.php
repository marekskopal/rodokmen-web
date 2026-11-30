<?php

declare(strict_types=1);

namespace Rodokmen\Site\Share;

use LogicException;
use Rodokmen\Site\Config;

/**
 * The secret part of a share link: "<id>.<signature>". The signature is an HMAC of the id with SITE_SECRET, so the
 * link can be shown again at any time, the file of the links alone does not give them away, and a new secret
 * invalidates every link at once. The password is not part of the key: changing it keeps the links working.
 */
final readonly class ShareToken
{
	private const SignatureLength = 32;

	public function __construct(private Config $config)
	{
	}

	/** Whether links can be signed (the same minimum as the login cookie, Auth::isConfigured). */
	public function isConfigured(): bool
	{
		return strlen($this->config->secret) >= 32;
	}

	public function create(string $id): string
	{
		if (!$this->isConfigured()) {
			// Such a link would never be accepted (verify), and with an empty secret anybody could sign one.
			throw new LogicException('SITE_SECRET must have at least 32 characters to sign share links');
		}

		return $id . '.' . $this->sign($id);
	}

	/** The id of a correctly signed token, null for anything else. */
	public function verify(string $token): ?string
	{
		if (!$this->isConfigured() || preg_match('/^([0-9a-f]{16})\.([0-9a-f]{' . self::SignatureLength . '})$/', $token, $m) !== 1) {
			return null;
		}

		return hash_equals($this->sign($m[1]), $m[2]) ? $m[1] : null;
	}

	private function sign(string $id): string
	{
		return substr(hash_hmac('sha256', 'share|' . $id, $this->config->secret), 0, self::SignatureLength);
	}
}
