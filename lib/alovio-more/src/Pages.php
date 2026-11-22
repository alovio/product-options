<?php
/**
 * Where "More from Alovio" gets a page of its own — once per site and platform group, never once per
 * plugin. A Booknetic add-on with a hub of its own (Essentials, Payments: 'tab' => true) shows the
 * screen as a hub tab, and then no Booknetic page is added at all. Otherwise the Booknetic group gets
 * one page under Booknetic's menu, and the WooCommerce/WordPress group one page under WooCommerce
 * when a WooCommerce plugin of ours is there, else under the first of our own menus that exists.
 *
 * @package Alovio\More
 */

namespace Alovio\More;

defined('ABSPATH') || exit;

final class Pages
{
    public const BOOKNETIC = 'alovio-more-booknetic';
    public const WORDPRESS = 'alovio-more';

    /**
     * @param array<string, array<string, mixed>> $hosts       folder => registration, in load order
     * @param array<string, mixed>                $topLevels   wp-admin top-level menu slugs present ($admin_page_hooks)
     * @param string|null                         $bookneticParent  Booknetic's own top-level slug on this site, if any
     * @return list<array{slug: string, parent: string, host: string}>
     */
    public static function plan(array $hosts, array $topLevels, ?string $bookneticParent): array
    {
        $pages = [];

        $bk = array_filter($hosts, static function ($h) {
            return in_array('booknetic', (array) ($h['platforms'] ?? []), true);
        });
        $hasTab = (bool) array_filter($bk, static function ($h) {
            return !empty($h['tab']);
        });
        if ($bk && !$hasTab) {
            $pages[] = ['slug' => self::BOOKNETIC, 'parent' => $bookneticParent ?? 'tools.php', 'host' => (string) array_key_first($bk)];
        }

        $wp = array_filter($hosts, static function ($h) {
            return (bool) array_intersect(['woocommerce', 'wordpress'], (array) ($h['platforms'] ?? []));
        });
        if ($wp) {
            $pick = null;
            foreach ($wp as $key => $h) {
                if (($h['menu'] ?? '') === 'woocommerce' && isset($topLevels['woocommerce'])) {
                    $pick = [$key, 'woocommerce'];
                    break;
                }
            }
            if ($pick === null) {
                foreach ($wp as $key => $h) {
                    $menu = (string) ($h['menu'] ?? '');
                    if ($menu !== '' && $menu !== 'woocommerce' && isset($topLevels[$menu])) {
                        $pick = [$key, $menu];
                        break;
                    }
                }
            }
            $pick = $pick ?? [(string) array_key_first($wp), 'tools.php'];
            $pages[] = ['slug' => self::WORDPRESS, 'parent' => $pick[1], 'host' => $pick[0]];
        }

        return $pages;
    }
}
