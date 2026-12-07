<?php
/**
 * The product list behind "More from Alovio": https://alovio.org/catalog.json, cached for a day,
 * with the copy shipped inside the plugin as the fallback.
 *
 * What comes back over the network is not trusted: an entry is kept only when it has every field
 * the screen needs, a known platform, and links that stay on alovio.org / demo.alovio.org.
 *
 * @package Alovio\More
 */

namespace Alovio\More;

defined('ABSPATH') || exit;

final class Catalog
{
    public const URL = 'https://alovio.org/catalog.json';
    public const VERSION = 1;
    public const PLATFORMS = ['booknetic', 'woocommerce', 'wordpress', 'themes'];
    private const LINK_HOSTS = ['alovio.org', 'demo.alovio.org'];
    private const IMAGE_HOSTS = ['alovio.org'];
    private const BUY_HOSTS = ['code-heaven.com'];
    // a screen in wp-admin; {booknetic} stands for booknetic-saas or booknetic, whichever the site runs
    private const ADMIN = '/^admin\.php\?page=(\{booknetic\}|[a-z0-9_-]+)(&module=[a-z0-9_-]+)?(&view=[a-z0-9._-]+)?$/';
    private const DAY = 86400;
    private const RETRY = 3600;

    /** @var callable(string): ?string  fetches a URL, returns the body or null */
    private $fetch;
    /** @var callable(string): mixed */
    private $cacheGet;
    /** @var callable(string, mixed, int): void */
    private $cacheSet;
    /** @var string */
    private $fallbackFile;
    /** @var bool */
    private $offline;

    public function __construct(callable $fetch, callable $cacheGet, callable $cacheSet, string $fallbackFile, bool $offline = false)
    {
        $this->fetch = $fetch;
        $this->cacheGet = $cacheGet;
        $this->cacheSet = $cacheSet;
        $this->fallbackFile = $fallbackFile;
        $this->offline = $offline;
    }

    /**
     * Every valid product, in the catalogue's order.
     *
     * @return list<array<string, mixed>>
     */
    public function products(): array
    {
        return $this->load()['products'];
    }

    /** When alovio.org last answered, or null when the list is the copy shipped with the plugin. */
    public function checkedAt(): ?int
    {
        return $this->load()['at'];
    }

    /** @return array{products: list<array<string, mixed>>, at: ?int} */
    private function load(): array
    {
        if ($this->offline) {
            return ['products' => $this->fallback(), 'at' => null];
        }
        $cached = ($this->cacheGet)('alovio_more_catalog');
        if (is_array($cached) && isset($cached['products']) && is_array($cached['products'])) {
            return ['products' => $cached['products'], 'at' => isset($cached['at']) ? (int) $cached['at'] : null];
        }
        $body = ($this->fetch)(self::URL);
        $products = $body !== null ? self::parse($body) : [];
        if ($products) {
            $entry = ['products' => $products, 'at' => time()];
            ($this->cacheSet)('alovio_more_catalog', $entry, self::DAY);
            return $entry;
        }
        // alovio.org unreachable or the answer unusable: show the shipped copy, and don't ask again
        // on every page load — try once more in an hour
        $entry = ['products' => $this->fallback(), 'at' => null];
        ($this->cacheSet)('alovio_more_catalog', $entry, self::RETRY);
        return $entry;
    }

    /** @return list<array<string, mixed>> */
    private function fallback(): array
    {
        $body = is_readable($this->fallbackFile) ? (string) file_get_contents($this->fallbackFile) : '';
        return self::parse($body);
    }

    /**
     * Decode a catalogue and keep only the entries that are safe and complete.
     *
     * @return list<array<string, mixed>>
     */
    public static function parse(string $body): array
    {
        $data = json_decode($body, true);
        if (!is_array($data) || ($data['version'] ?? null) !== self::VERSION || !is_array($data['products'] ?? null)) {
            return [];
        }
        $out = [];
        $seen = [];
        foreach ($data['products'] as $p) {
            $clean = self::entry($p);
            if ($clean !== null && !isset($seen[$clean['slug']])) {
                $seen[$clean['slug']] = true;
                $out[] = $clean;
            }
        }
        return $out;
    }

    /**
     * @param mixed $p
     * @return array<string, mixed>|null
     */
    private static function entry($p): ?array
    {
        if (!is_array($p)) {
            return null;
        }
        foreach (['slug', 'name', 'platform', 'line', 'price', 'url', 'plugin'] as $k) {
            if (!isset($p[$k]) || !is_string($p[$k]) || trim($p[$k]) === '') {
                return null;
            }
        }
        if (!in_array($p['platform'], self::PLATFORMS, true)
            || !preg_match('/^[a-z0-9-]+$/', $p['slug'])
            || !preg_match('/^[a-z0-9._-]+$/', $p['plugin'])
            || !self::onHosts($p['url'], self::LINK_HOSTS)) {
            return null;
        }
        $optional = static function ($v, array $hosts): ?string {
            return is_string($v) && self::onHosts($v, $hosts) ? $v : null;
        };
        return [
            'slug' => $p['slug'],
            'name' => $p['name'],
            'platform' => $p['platform'],
            'line' => $p['line'],
            'price' => $p['price'],
            'regularPrice' => isset($p['regularPrice']) && is_string($p['regularPrice']) ? $p['regularPrice'] : null,
            'free' => !empty($p['free']),
            'badge' => isset($p['badge']) && $p['badge'] === 'new' ? 'new' : null,
            'url' => $p['url'],
            'demo' => $optional($p['demo'] ?? null, self::LINK_HOSTS),
            'docs' => $optional($p['docs'] ?? null, self::LINK_HOSTS),
            'cover' => $optional($p['cover'] ?? null, self::IMAGE_HOSTS),
            'plugin' => $p['plugin'],
            // a theme's folder under wp-content/themes: that, not a plugin, says whether the site has it
            'theme' => isset($p['theme']) && is_string($p['theme']) && preg_match('/^[a-z0-9._-]+$/', $p['theme']) ? $p['theme'] : null,
            'buy' => $optional($p['buy'] ?? null, self::BUY_HOSTS),
            'needs' => isset($p['needs']) && is_string($p['needs']) && preg_match('/^[a-z0-9-]+$/', $p['needs']) ? $p['needs'] : null,
            'admin' => isset($p['admin']) && is_string($p['admin']) && preg_match(self::ADMIN, $p['admin']) ? $p['admin'] : null,
        ];
    }

    /** An https URL whose host is exactly one of ours. */
    private static function onHosts(string $url, array $hosts): bool
    {
        $parts = parse_url($url);
        return is_array($parts)
            && ($parts['scheme'] ?? '') === 'https'
            && in_array(strtolower($parts['host'] ?? ''), $hosts, true)
            && !isset($parts['user'])
            && !isset($parts['pass']);
    }
}
