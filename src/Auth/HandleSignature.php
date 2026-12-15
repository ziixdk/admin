<?php

namespace ZiiX\Admin\Auth;

use ZiiX\Admin\Facades\Admin;

/**
 * Signs what a page offers to the generic handle endpoints.
 *
 * _handle_form_, _handle_action_, _handle_selectable_ and _handle_renderable_
 * have no route of their own to hang a permission on, so the permission
 * middleware lets them through and they used to run whatever class the request
 * named. Any admin, whatever their role, could post to a settings form they were
 * never shown, or run Delete against any model.
 *
 * Now the page that renders a form, an action, a selectable or a renderable signs
 * it for the admin looking at it, and the handler runs only what carries a valid
 * signature. Rendering that page already went through the route permission, so a
 * signature means "this admin was allowed to see this offered to them". Nothing
 * is stored: the signature is an HMAC over the class, whatever it acts on and the
 * admin's id, keyed with the app key.
 */
class HandleSignature
{
    public static function sign(string $type, string $class, array $bound = []): string
    {
        return hash_hmac('sha256', self::payload($type, $class, $bound), self::key());
    }

    public static function valid(string $type, ?string $class, array $bound, $signature): bool
    {
        if (!is_string($class) || $class === '' || !is_string($signature) || $signature === '') {
            return false;
        }

        return hash_equals(self::sign($type, $class, $bound), $signature);
    }

    /**
     * Query strings drop null and turn booleans into 0/1, so arguments are put
     * into the same shape before signing and before checking.
     */
    public static function normalizeArgs(array $args): array
    {
        $out = [];
        foreach ($args as $arg) {
            if ($arg === null) {
                continue;
            }
            $out[] = is_bool($arg) ? (string) (int) $arg : (string) $arg;
        }

        return $out;
    }

    protected static function payload(string $type, string $class, array $bound): string
    {
        // Classes travel both as Foo\Bar and as Foo_Bar; sign one form of them.
        $class = ltrim(str_replace('_', '\\', $class), '\\');

        return implode("\n", [
            $type,
            $class,
            json_encode(array_values($bound)),
            (string) (Admin::user()?->getKey() ?? ''),
        ]);
    }

    protected static function key(): string
    {
        return 'ziix-admin-handle|'.config('app.key');
    }
}
