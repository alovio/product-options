<?php
/**
 * What one host plugin shows: the catalogue's products for the platforms the site runs, each with
 * its state on this site, and links that say which plugin they came from.
 *
 * @package Alovio\More
 */

namespace Alovio\More;

defined('ABSPATH') || exit;

final class Products
{
    public const ACTIVE = 'active';
    public const INSTALLED = 'installed';
    public const MISSING = 'missing';

    /**
     * @param list<array<string, mixed>> $catalog
     * @param list<string>               $platforms  e.g. ['booknetic'] or ['woocommerce', 'wordpress']
     * @param array<string, bool>        $installed  plugin folder => is it active
     * @param string                     $source     the host plugin's folder, for utm_source
     * @param array<string, bool>        $themes     theme folder => is it the active theme (or its parent)
     * @return list<array<string, mixed>>
     */
    public static function view(array $catalog, array $platforms, array $installed, string $source, array $themes = []): array
    {
        $out = [];
        foreach ($catalog as $p) {
            if (!in_array($p['platform'], $platforms, true)) {
                continue;
            }
            $p['state'] = ($p['platform'] === 'themes' && !empty($p['theme']))
                ? self::state((string) $p['theme'], $themes)
                : self::state((string) $p['plugin'], $installed);
            foreach (['url', 'demo', 'docs'] as $k) {
                if (!empty($p[$k])) {
                    $p[$k] = self::withUtm((string) $p[$k], $source);
                }
            }
            $out[] = $p;
        }
        return $out;
    }

    /** @param array<string, bool> $installed */
    public static function state(string $folder, array $installed): string
    {
        if (!array_key_exists($folder, $installed)) {
            return self::MISSING;
        }
        return $installed[$folder] ? self::ACTIVE : self::INSTALLED;
    }

    /**
     * Plugin folder => active, from WordPress's own list of installed plugins ("folder/file.php").
     *
     * @param array<string, mixed> $plugins  get_plugins()
     * @param callable(string): bool $isActive  is_plugin_active
     * @return array<string, bool>
     */
    public static function installed(array $plugins, callable $isActive): array
    {
        $map = [];
        foreach (array_keys($plugins) as $file) {
            $folder = strpos($file, '/') !== false ? substr($file, 0, (int) strpos($file, '/')) : basename($file, '.php');
            $map[$folder] = ($map[$folder] ?? false) || (bool) $isActive($file);
        }
        return $map;
    }

    /**
     * Theme folder => is it in use: the active theme, or the parent of an active child theme.
     *
     * @param list<string> $folders  array_keys(wp_get_themes())
     * @return array<string, bool>
     */
    public static function themes(array $folders, string $stylesheet, string $template): array
    {
        $map = [];
        foreach ($folders as $folder) {
            $map[(string) $folder] = $folder === $stylesheet || $folder === $template;
        }
        return $map;
    }

    /** Tag a link with the plugin it was clicked in, keeping any query it already has. */
    public static function withUtm(string $url, string $source): string
    {
        $hash = '';
        if (($h = strpos($url, '#')) !== false) {
            $hash = substr($url, $h);
            $url = substr($url, 0, $h);
        }
        $query = http_build_query(['utm_source' => $source, 'utm_medium' => 'plugin', 'utm_campaign' => 'more-from-alovio']);
        return $url . (strpos($url, '?') === false ? '?' : '&') . $query . $hash;
    }
}
