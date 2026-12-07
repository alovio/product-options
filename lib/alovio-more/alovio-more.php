<?php
/**
 * "More from Alovio" — the screen inside every Alovio plugin that shows the other Alovio products
 * for the same platform. Each plugin ships a copy of this folder and requires this file; when a site
 * runs several Alovio plugins, the newest copy loads, once, and serves them all.
 *
 * A host plugin does two things:
 *
 *     require __DIR__ . '/lib/alovio-more/alovio-more.php';
 *     alovio_more_host(['plugin' => 'alovio-payments', 'name' => 'Alovio Payments', 'platforms' => ['booknetic']]);
 *
 * Nothing is fetched until the screen is opened; the list comes from https://alovio.org/catalog.json
 * (cached a day; the copy in this folder when alovio.org can't be reached). Define
 * ALOVIO_NO_UPDATE_CHECK (or ALOVIO_MORE_OFFLINE) as true and only the shipped copy is used.
 *
 * @package Alovio\More
 */

defined('ABSPATH') || exit;

// This copy offers itself; the loader below picks the newest copy on the site.
$GLOBALS['alovio_more']['copies'][__DIR__] = '1.0.3';

if (!function_exists('alovio_more_host')) {
    /**
     * Register the plugin that carries this screen. A plugin that draws the screen inside itself, as a
     * hub tab or in its own settings, passes 'tab' => true; any other names its admin menu
     * ('menu' => parent slug), and the module gives the screen one page per platform group under the
     * best of those menus.
     *
     * @param array{plugin: string, name: string, platforms: list<string>, tab?: bool, menu?: string} $host
     */
    function alovio_more_host(array $host): void
    {
        if (!empty($host['plugin'])) {
            $GLOBALS['alovio_more']['hosts'][(string) $host['plugin']] = $host;
        }
    }

    /** Only the person who runs the site — never a Booknetic SaaS tenant, never a customer. */
    function alovio_more_can_see(): bool
    {
        return function_exists('current_user_can') && current_user_can('manage_options');
    }

    /**
     * The products to show inside one host, with their state on this site.
     *
     * @return list<array<string, mixed>>
     */
    function alovio_more_products(string $host): array
    {
        return class_exists('\Alovio\More\Module', false) ? \Alovio\More\Module::products($host) : [];
    }

    /**
     * Print the screen inside a host: ['card' => true] in Booknetic's panel, ['frame' => true] on a
     * page of its own, nothing in a hub that frames it already. In a view loaded over AJAX, pass
     * 'return' => the admin page the visitor is on.
     *
     * @param array{frame?: bool, card?: bool, return?: string} $opts
     */
    function alovio_more_render(string $host, array $opts = []): void
    {
        if (class_exists('\Alovio\More\Module', false)) {
            \Alovio\More\Module::render($host, $opts);
        }
    }

    // Every plugin has been included by now; load the newest copy of the module.
    add_action(
        'plugins_loaded',
        static function (): void {
            $copies = $GLOBALS['alovio_more']['copies'] ?? [];
            if (!$copies || class_exists('\Alovio\More\Module', false)) {
                return;
            }
            uasort($copies, 'version_compare');
            end($copies);
            $dir = (string) key($copies);
            require_once $dir . '/src/Catalog.php';
            require_once $dir . '/src/Products.php';
            require_once $dir . '/src/Screen.php';
            require_once $dir . '/src/Pages.php';
            require_once $dir . '/src/Module.php';
            \Alovio\More\Module::boot($dir, (string) current($copies));
        },
        5
    );
}
