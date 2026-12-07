<?php
/**
 * The loaded copy of "More from Alovio": wires the catalogue to WordPress (HTTP, transients, the
 * installed-plugins list) and answers for each host plugin.
 *
 * @package Alovio\More
 */

namespace Alovio\More;

defined('ABSPATH') || exit;

final class Module
{
    /** @var string */
    private static $dir = '';
    /** @var string */
    private static $version = '';
    /** @var Catalog|null */
    private static $catalog = null;

    public static function boot(string $dir, string $version): void
    {
        self::$dir = $dir;
        self::$version = $version;
        add_action('admin_post_alovio_more_activate', [self::class, 'activate']);
        // late, so every host's own menu (and Booknetic's, WooCommerce's) exists by then
        add_action('admin_menu', [self::class, 'menus'], 99);
    }

    /** One page per platform group that has no hub tab — see Pages::plan(). */
    public static function menus(): void
    {
        global $admin_page_hooks;
        $hosts = $GLOBALS['alovio_more']['hosts'] ?? [];
        if (!$hosts || !alovio_more_can_see()) {
            return;
        }
        foreach (Pages::plan($hosts, (array) $admin_page_hooks, self::bookneticParent((array) $admin_page_hooks)) as $page) {
            $host = $page['host'];
            add_submenu_page(
                $page['parent'],
                'More from Alovio',
                'More from Alovio',
                'manage_options',
                $page['slug'],
                static function () use ($host): void {
                    echo '<div class="wrap"><h1 class="screen-reader-text">More from Alovio</h1><hr class="wp-header-end">';
                    self::render($host, ['frame' => true]);
                    echo '</div>';
                }
            );
        }
    }

    /**
     * Booknetic's own top-level menu: booknetic-saas on SaaS, otherwise the slug Booknetic reports
     * (White Label renames it, so a hardcoded 'booknetic' would miss).
     *
     * @param array<string, mixed> $top
     */
    private static function bookneticParent(array $top): ?string
    {
        if (isset($top['booknetic-saas'])) {
            return 'booknetic-saas';
        }
        $backend = '\\BookneticApp\\Providers\\Core\\Backend';
        try {
            if (class_exists($backend) && method_exists($backend, 'getSlugName')) {
                $slug = (string) $backend::getSlugName();
                if ($slug !== '' && isset($top[$slug])) {
                    return $slug;
                }
            }
        } catch (\Throwable $e) {
            // fall through
        }
        return isset($top['booknetic']) ? 'booknetic' : null;
    }

    public static function version(): string
    {
        return self::$version;
    }

    /**
     * The products a host shows, filtered to its platforms, each with its state on this site.
     *
     * @return list<array<string, mixed>>
     */
    public static function products(string $host): array
    {
        $hosts = $GLOBALS['alovio_more']['hosts'] ?? [];
        if (!isset($hosts[$host]) || !alovio_more_can_see()) {
            return [];
        }
        $platforms = array_values(array_intersect((array) ($hosts[$host]['platforms'] ?? []), Catalog::PLATFORMS));
        // Themes show on every site, whatever the host plugin is for.
        $platforms = array_values(array_unique(array_merge($platforms, ['themes'])));
        return Products::view(self::catalog()->products(), $platforms, self::installed(), $host, self::themes());
    }

    /**
     * Print the screen inside a host. In a hub that draws its own head and tabs, pass
     * ['card' => true] for a white card (Essentials, in Booknetic's panel) or nothing (Payments,
     * whose hub already frames it); a page of its own passes ['frame' => true].
     *
     * A screen drawn into a view that is loaded over AJAX (a plugin's settings view) passes 'return':
     * the admin page the visitor is on. Without it, "Activate" would come back to admin-ajax.php.
     *
     * @param array{frame?: bool, card?: bool, return?: string} $opts
     */
    public static function render(string $host, array $opts = []): void
    {
        $hosts = $GLOBALS['alovio_more']['hosts'] ?? [];
        if (!isset($hosts[$host]) || !alovio_more_can_see()) {
            return;
        }
        $return = isset($opts['return']) ? (string) $opts['return'] : '';
        // After "Activate" the page comes back with ?amo_on=…; an AJAX-loaded view only sees it there.
        $query = $_GET;
        if ($return !== '') {
            parse_str((string) wp_parse_url($return, PHP_URL_QUERY), $fromReturn);
            $query += $fromReturn;
        }
        $installed = self::installed();
        $model = Screen::model(self::products($host), $hosts[$host], $installed, [
            'checkedAt' => self::catalog()->checkedAt(),
            'offline' => self::offline(),
            'now' => time(),
            'canActivate' => current_user_can('activate_plugins'),
            'canSwitchThemes' => current_user_can('switch_themes'),
            'justOn' => isset($query['amo_on']) ? sanitize_key(wp_unslash((string) $query['amo_on'])) : '',
            'error' => isset($query['amo_err']) ? sanitize_key(wp_unslash((string) $query['amo_err'])) : '',
            'adminUrl' => static function (string $path): string {
                return admin_url($path);
            },
            'activateUrl' => admin_url('admin-post.php'),
            'returnUrl' => $return !== '' ? remove_query_arg(['amo_on', 'amo_err'], $return) : remove_query_arg(['amo_on', 'amo_err']),
            'nonce' => wp_create_nonce('alovio_more_activate'),
        ]);
        Screen::render(
            $model,
            (string) ($hosts[$host]['name'] ?? 'this plugin'),
            trailingslashit(plugins_url('assets', self::$dir . '/alovio-more.php')),
            self::$version,
            !empty($opts['frame']),
            !empty($opts['card']),
            Products::withUtm('https://alovio.org/', $host)
        );
    }

    /**
     * "Activate X" on the screen. Only a product from the catalogue, only one already installed,
     * only for someone who may activate plugins — this cannot switch on anything else on the site.
     */
    public static function activate(): void
    {
        check_admin_referer('alovio_more_activate');
        $back = wp_validate_redirect(wp_unslash((string) ($_POST['return'] ?? '')), admin_url());
        if (!alovio_more_can_see() || !current_user_can('activate_plugins')) {
            wp_die(esc_html__('Sorry, you are not allowed to activate plugins on this site.'), '', ['response' => 403, 'back_link' => true]);
        }
        $slug = sanitize_key(wp_unslash((string) ($_POST['product'] ?? '')));
        $folder = null;
        foreach (self::catalog()->products() as $p) {
            // themes are switched under Appearance, never from here
            if ($p['slug'] === $slug && $p['platform'] !== 'themes') {
                $folder = (string) $p['plugin'];
            }
        }
        $file = null;
        if ($folder !== null) {
            if (!function_exists('get_plugins')) {
                require_once ABSPATH . 'wp-admin/includes/plugin.php';
            }
            foreach (array_keys(get_plugins()) as $f) {
                if (strpos($f, $folder . '/') === 0) {
                    $file = $f;
                    break;
                }
            }
        }
        if ($file === null) {
            wp_safe_redirect(add_query_arg('amo_err', 'missing', $back));
            exit;
        }
        $result = activate_plugin($file, '', false);
        wp_safe_redirect(add_query_arg(is_wp_error($result) ? ['amo_err' => 'failed'] : ['amo_on' => $slug], $back));
        exit;
    }

    /** The site said "send nothing": only the list shipped with the plugin is used. */
    private static function offline(): bool
    {
        return (defined('ALOVIO_NO_UPDATE_CHECK') && ALOVIO_NO_UPDATE_CHECK)
            || (defined('ALOVIO_MORE_OFFLINE') && ALOVIO_MORE_OFFLINE);
    }

    private static function catalog(): Catalog
    {
        if (self::$catalog === null) {
            $offline = self::offline();
            self::$catalog = new Catalog(
                static function (string $url): ?string {
                    // a plain user agent: WordPress's default one carries the site's address
                    $res = wp_remote_get($url, ['timeout' => 5, 'user-agent' => 'Alovio-More/' . self::$version, 'redirection' => 2]);
                    if (is_wp_error($res) || (int) wp_remote_retrieve_response_code($res) !== 200) {
                        return null;
                    }
                    return (string) wp_remote_retrieve_body($res);
                },
                static function (string $key) {
                    return get_site_transient($key);
                },
                static function (string $key, $value, int $ttl): void {
                    set_site_transient($key, $value, $ttl);
                },
                self::$dir . '/catalog.json',
                $offline
            );
        }
        return self::$catalog;
    }

    /** @return array<string, bool> */
    /** @return array<string, bool> theme folder => in use */
    private static function themes(): array
    {
        return Products::themes(array_map('strval', array_keys(wp_get_themes())), (string) get_stylesheet(), (string) get_template());
    }

    private static function installed(): array
    {
        if (!function_exists('get_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        return Products::installed(get_plugins(), 'is_plugin_active');
    }
}
