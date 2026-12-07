<?php
/**
 * The "More from Alovio" screen: the view model (what goes in which section, with which words) and
 * the markup (views/screen.php). The model is plain data so it can be tested without WordPress.
 *
 * @package Alovio\More
 */

namespace Alovio\More;

defined('ABSPATH') || exit;

final class Screen
{
    /**
     * @param list<array<string, mixed>> $products   Products::view() output for this host
     * @param array<string, mixed>       $host       ['plugin' => folder, 'platforms' => […]]
     * @param array<string, bool>        $installed  folder => active
     * @param array{checkedAt: ?int, offline?: bool, now: int, canActivate: bool, justOn: string, error?: string, adminUrl: callable(string): string, activateUrl: string, returnUrl: string, nonce: string} $ctx
     * @return array<string, mixed>
     */
    public static function model(array $products, array $host, array $installed, array $ctx): array
    {
        $booknetic = in_array('booknetic', (array) ($host['platforms'] ?? []), true);
        $bySlug = [];
        foreach ($products as $p) {
            $bySlug[$p['slug']] = $p;
        }
        // {booknetic} in an admin path is whichever Booknetic the site runs
        $bkPage = !empty($installed['booknetic-saas']) ? 'booknetic-saas' : 'booknetic';
        $open = static function (array $p) use ($ctx, $bkPage): ?string {
            return empty($p['admin']) ? null : ($ctx['adminUrl'])(str_replace('{booknetic}', $bkPage, (string) $p['admin']));
        };

        $ready = $fresh = $have = [];
        foreach ($products as $p) {
            $self = ($p['plugin'] ?? '') === ($host['plugin'] ?? null);
            $theme = ($p['platform'] ?? '') === 'themes';
            $base = $p + ['self' => $self, 'open' => $self ? null : $open($p), 'isTheme' => $theme,
                // an installed theme is previewed and switched to under Appearance, not here
                'themeUrl' => $theme && !empty($p['theme']) ? ($ctx['adminUrl'])('themes.php?theme=' . rawurlencode((string) $p['theme'])) : null];
            if ($p['state'] === Products::INSTALLED) {
                $ready[] = $base;
            } elseif ($p['state'] === Products::ACTIVE) {
                $have[] = $base;
            } else {
                $need = !empty($p['needs']) && isset($bySlug[$p['needs']]) ? $bySlug[$p['needs']] : null;
                $base['need'] = $need === null ? null : [
                    'name' => $need['name'],
                    'note' => $need['state'] === Products::ACTIVE ? 'It’s active on this site, so you’re set.'
                        : ($need['state'] === Products::INSTALLED ? 'It’s installed — switch it on above.' : 'It’s free, and it’s on this list too.'),
                ];
                $base['cta'] = $p['free'] ? 'Download free' : 'Buy on Code Heaven';
                $base['get'] = $p['free'] || empty($p['buy']) ? $p['url'] : $p['buy'];
                $base['terms'] = $p['free'] ? ($theme ? 'Free theme' : 'Free plugin') : 'One-time';
                $base['fine'] = $p['free'] ? 'Direct download from alovio.org.' : 'Checkout on Code Heaven.';
                $fresh[] = $base;
            }
        }
        // the plugin you're in leads the active list
        usort($have, static function ($a, $b) {
            return (int) $b['self'] - (int) $a['self'];
        });

        // Not on the site yet, by kind: the host's own line first, then the themes.
        $kind = $booknetic ? 'Booknetic add-ons' : 'Plugins';
        $groups = [];
        foreach ([
            ['plugins', $kind, $booknetic ? 'One-time · checkout on Code Heaven' : 'Free ones download from alovio.org · paid ones check out on Code Heaven', false],
            ['themes', 'Themes', 'One-time · checkout on Code Heaven', true],
        ] as [$key, $title, $note, $themes]) {
            $items = array_values(array_filter($fresh, static function ($p) use ($themes) {
                return $p['isTheme'] === $themes;
            }));
            if ($items) {
                $groups[] = ['key' => $key, 'title' => $title, 'note' => $note, 'items' => $items];
            }
        }

        $justOn = null;
        if ($ctx['justOn'] !== '' && isset($bySlug[$ctx['justOn']]) && $bySlug[$ctx['justOn']]['state'] === Products::ACTIVE) {
            $justOn = $bySlug[$ctx['justOn']] + ['open' => $open($bySlug[$ctx['justOn']])];
        }

        $plat = $booknetic ? 'Booknetic' : 'WooCommerce & WordPress';
        $checked = $ctx['checkedAt'];
        return [
            'booknetic' => $booknetic,
            'eyebrow' => ($checked ? 'Live from alovio.org · ' : '') . count($products) . ' for ' . ($booknetic ? 'Booknetic & themes' : 'WooCommerce, WordPress & themes'),
            'lede' => $booknetic
                ? 'The other Alovio add-ons for Booknetic, and our WordPress themes. Each is a one-time purchase; what’s already on this site is listed last.'
                : 'The other Alovio plugins for WooCommerce and WordPress, and our WordPress themes. Most plugins are free; what’s already on this site is listed last.',
            // Booknetic SaaS has a platform and businesses on it; a regular Booknetic site has neither.
            'only' => $booknetic && $bkPage === 'booknetic-saas'
                ? 'It’s shown to the platform owner. Businesses on your platform and their customers never see it.'
                : ($booknetic
                    ? 'It’s shown to site administrators. Your staff and customers never see it.'
                    : 'It’s shown to site administrators. Your customers never see it.'),
            'platName' => $booknetic ? 'Booknetic' : 'WooCommerce and WordPress',
            'buyRule' => $booknetic ? 'One-time · checkout on Code Heaven' : 'Free ones download from alovio.org · paid ones check out on Code Heaven',
            'ready' => $ready,
            'fresh' => $fresh,
            'have' => $have,
            // what the page shows: the kinds not here yet, then one list of what is (active first)
            'groups' => $groups,
            'here' => array_merge($have, $ready),
            'kind' => $kind,
            'counts' => ['all' => count($products), 'new' => count($fresh), 'here' => count($ready) + count($have), 'active' => count($have), 'ready' => count($ready),
                'plugins' => count(array_filter($fresh, static function ($p) { return !$p['isTheme']; })),
                'themes' => count(array_filter($fresh, static function ($p) { return $p['isTheme']; }))],
            'checked' => $checked ? self::ago($ctx['now'] - $checked) : null,
            'offline' => !empty($ctx['offline']),
            'justOn' => $justOn,
            'error' => ['failed' => 'WordPress couldn’t switch it on. Open Plugins to see why.', 'missing' => 'That plugin isn’t installed on this site any more.'][$ctx['error'] ?? ''] ?? null,
            'canActivate' => $ctx['canActivate'],
            'canSwitchThemes' => !empty($ctx['canSwitchThemes']),
            'activateUrl' => $ctx['activateUrl'],
            'returnUrl' => $ctx['returnUrl'],
            'nonce' => $ctx['nonce'],
        ];
    }

    /** "just now", "3 hours ago" — the catalogue is at most a day old. */
    public static function ago(int $seconds): string
    {
        if ($seconds < 120) {
            return 'just now';
        }
        if ($seconds < 7200) {
            return (int) floor($seconds / 60) . ' minutes ago';
        }
        return (int) floor($seconds / 3600) . ' hours ago';
    }

    /** @param array<string, mixed> $m */
    public static function render(array $m, string $hostName, string $assets, string $version, bool $frame, bool $card, string $homeUrl): void
    {
        $esc = static function ($s): string {
            return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
        };
        require dirname(__DIR__) . '/views/screen.php';
    }
}
