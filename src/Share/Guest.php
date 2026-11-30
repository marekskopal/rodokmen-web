<?php

declare(strict_types=1);

namespace Rodokmen\Site\Share;

/**
 * The share link the current request is shown through; null for the family (logged in with the password) and for
 * the pages anybody may open. AuthMiddleware sets it before any page is rendered.
 */
final class Guest
{
	private ?ShareScope $scope = null;

	private string $loginUrl = '/prihlaseni';

	/** @param string $loginUrl the login form leading back to the page, for a relative who has the password */
	public function enter(?ShareScope $scope, string $loginUrl = '/prihlaseni'): void
	{
		$this->scope = $scope;
		$this->loginUrl = $loginUrl;
	}

	public function loginUrl(): string
	{
		return $this->loginUrl;
	}

	public function scope(): ?ShareScope
	{
		return $this->scope;
	}
}
