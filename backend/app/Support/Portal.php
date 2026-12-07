<?php

namespace App\Support;

use Illuminate\Http\Request;

/** Which hostname-based portal a request arrived on (see config/hpay.php). */
class Portal
{
    public const STAFF = 'staff';
    public const AGENT = 'agent';
    public const API = 'api';

    /** True once at least one portal domain is configured. */
    public static function enabled(): bool
    {
        return (bool) array_filter(config('hpay.domains', []));
    }

    /** staff | agent | api, or null for any other host. */
    public static function current(?Request $request = null): ?string
    {
        $host = strtolower(($request ?? request())->getHost());
        foreach (config('hpay.domains', []) as $portal => $domain) {
            if ($domain && strtolower($domain) === $host) {
                return $portal;
            }
        }

        return null;
    }

    /** Roles allowed to sign in here; null means no restriction. */
    public static function roles(?Request $request = null): ?array
    {
        $portal = self::current($request);

        return $portal ? (config("hpay.portal_roles.$portal") ?: null) : null;
    }

    public static function allows(?string $role, ?Request $request = null): bool
    {
        $roles = self::roles($request);

        return $roles === null || in_array($role, $roles, true);
    }

    public static function url(string $portal, string $path = '/'): ?string
    {
        $domain = config("hpay.domains.$portal");

        return $domain ? (request()->getScheme().'://'.$domain.'/'.ltrim($path, '/')) : null;
    }
}
