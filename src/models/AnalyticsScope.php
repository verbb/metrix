<?php
namespace verbb\metrix\models;

use Craft;
use craft\base\Model;
use craft\models\Site;

/**
 * View-level analytics filter applied when fetching widget data.
 *
 * Modes:
 * - none: no filter
 * - craftSite: resolve hostname/path from a Craft site’s base URL
 * - path: explicit path prefix (page path)
 * - hostname: explicit hostname
 */
class AnalyticsScope extends Model
{
    // Constants
    // =========================================================================

    public const MODE_NONE = 'none';
    public const MODE_CRAFT_SITE = 'craftSite';
    public const MODE_PATH = 'path';
    public const MODE_HOSTNAME = 'hostname';

    public const MATCH_BEGINS_WITH = 'begins_with';
    public const MATCH_EXACT = 'exact';
    public const MATCH_CONTAINS = 'contains';


    // Properties
    // =========================================================================

    public string $mode = self::MODE_NONE;
    public ?int $craftSiteId = null;
    public ?string $pathPrefix = null;
    public ?string $hostname = null;
    public string $match = self::MATCH_BEGINS_WITH;


    // Static Methods
    // =========================================================================

    public static function fromConfig(mixed $config): self
    {
        if ($config instanceof self) {
            return $config;
        }

        if (!is_array($config)) {
            return new self();
        }

        return new self([
            'mode' => $config['mode'] ?? self::MODE_NONE,
            'craftSiteId' => isset($config['craftSiteId']) && $config['craftSiteId'] !== ''
                ? (int)$config['craftSiteId']
                : null,
            'pathPrefix' => $config['pathPrefix'] ?? null,
            'hostname' => $config['hostname'] ?? null,
            'match' => $config['match'] ?? self::MATCH_BEGINS_WITH,
        ]);
    }


    // Public Methods
    // =========================================================================

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        $rules[] = [['mode'], 'in', 'range' => [
            self::MODE_NONE,
            self::MODE_CRAFT_SITE,
            self::MODE_PATH,
            self::MODE_HOSTNAME,
        ]];
        $rules[] = [['match'], 'in', 'range' => [
            self::MATCH_BEGINS_WITH,
            self::MATCH_EXACT,
            self::MATCH_CONTAINS,
        ]];
        $rules[] = [['craftSiteId'], 'required', 'when' => fn() => $this->mode === self::MODE_CRAFT_SITE];
        $rules[] = [['pathPrefix'], 'required', 'when' => fn() => $this->mode === self::MODE_PATH];
        $rules[] = [['hostname'], 'required', 'when' => fn() => $this->mode === self::MODE_HOSTNAME];

        return $rules;
    }

    public function toConfig(): array
    {
        return [
            'mode' => $this->mode,
            'craftSiteId' => $this->craftSiteId,
            'pathPrefix' => $this->pathPrefix !== null && $this->pathPrefix !== ''
                ? $this->normalizePathPrefix($this->pathPrefix)
                : null,
            'hostname' => $this->hostname !== null && $this->hostname !== ''
                ? strtolower(trim($this->hostname))
                : null,
            'match' => $this->match ?: self::MATCH_BEGINS_WITH,
        ];
    }

    public function isActive(): bool
    {
        if ($this->mode === self::MODE_NONE) {
            return false;
        }

        return $this->getResolvedHostname() !== null || $this->getResolvedPathPrefix() !== null;
    }

    /**
     * Stable cache-key fragment for this scope (resolved values, not just stored IDs).
     */
    public function cacheKey(): string
    {
        if (!$this->isActive()) {
            return 'scope:none';
        }

        $parts = [$this->mode];

        if ($hostname = $this->getResolvedHostname()) {
            $parts[] = $hostname;
            $parts[] = $this->getHostnameMatch();
        }

        if ($pathPrefix = $this->getResolvedPathPrefix()) {
            $parts[] = $pathPrefix;
            $parts[] = $this->getPathMatch();
        }

        return 'scope:' . implode(':', $parts);
    }

    public function getResolvedHostname(): ?string
    {
        if ($this->mode === self::MODE_HOSTNAME) {
            $host = strtolower(trim((string)$this->hostname));

            return $host !== '' ? $host : null;
        }

        if ($this->mode === self::MODE_CRAFT_SITE) {
            $resolved = $this->_resolveCraftSite();

            return $resolved['hostname'] ?? null;
        }

        return null;
    }

    public function getResolvedPathPrefix(): ?string
    {
        if ($this->mode === self::MODE_PATH) {
            return $this->normalizePathPrefix((string)$this->pathPrefix);
        }

        if ($this->mode === self::MODE_CRAFT_SITE) {
            $resolved = $this->_resolveCraftSite();

            return $resolved['pathPrefix'] ?? null;
        }

        return null;
    }

    /** Match mode for hostname filters (Craft site → exact). */
    public function getHostnameMatch(): string
    {
        return $this->mode === self::MODE_CRAFT_SITE
            ? self::MATCH_EXACT
            : ($this->match ?: self::MATCH_BEGINS_WITH);
    }

    /** Match mode for path filters (Craft site → begins with). */
    public function getPathMatch(): string
    {
        return $this->mode === self::MODE_CRAFT_SITE
            ? self::MATCH_BEGINS_WITH
            : ($this->match ?: self::MATCH_BEGINS_WITH);
    }

    /**
     * Whether a begins-with path filter must stop at a path-segment boundary. A Craft site under
     * `/de/` covers `/de` and `/de/…`, but not sibling paths such as `/design`. Manual path prefixes
     * keep plain prefix matching, where users can enter `/de/` themselves.
     */
    public function isPathSegmentMatch(): bool
    {
        return $this->mode === self::MODE_CRAFT_SITE && $this->getPathMatch() === self::MATCH_BEGINS_WITH;
    }

    public function getCraftSite(): ?Site
    {
        if (!$this->craftSiteId) {
            return null;
        }

        // Include disabled sites in every request, as Craft's default leaves them out of requests without a CP session,
        // such as its HTTP MCP server. Only a deleted site makes the scope unavailable.
        return Craft::$app->getSites()->getSiteById($this->craftSiteId, withDisabled: true);
    }

    public function getSummaryLabel(): ?string
    {
        if (!$this->isActive()) {
            return null;
        }

        if ($this->mode === self::MODE_CRAFT_SITE && ($site = $this->getCraftSite())) {
            return Craft::t('metrix', 'Craft site: {name}', ['name' => $site->name]);
        }

        if ($host = $this->getResolvedHostname()) {
            return Craft::t('metrix', 'Hostname: {value}', ['value' => $host]);
        }

        if ($path = $this->getResolvedPathPrefix()) {
            return Craft::t('metrix', 'Path: {value}', ['value' => $path]);
        }

        return null;
    }

    public function normalizePathPrefix(string $path): ?string
    {
        $path = trim($path);

        if ($path === '') {
            return null;
        }

        if (!str_starts_with($path, '/')) {
            $path = '/' . $path;
        }

        // A root prefix matches everything, but exact matching selects only the homepage.
        if ($path === '/' && $this->getPathMatch() !== self::MATCH_EXACT) {
            return null;
        }

        return $path;
    }


    // Private Methods
    // =========================================================================

    /**
     * Map a Craft site base URL to hostname and/or path filters.
     * Different host from primary → hostname, plus the site's path when it has one. When the primary has no URLs, a
     * different host from another site counts instead. Same host → path prefix, unless the site is at the root of a host
     * no other site uses while other sites use other hosts.
     *
     * @return array{hostname: ?string, pathPrefix: ?string}
     */
    private function _resolveCraftSite(): array
    {
        $site = $this->getCraftSite();

        if (!$site) {
            return ['hostname' => null, 'pathPrefix' => null];
        }

        $siteUrl = rtrim((string)$site->getBaseUrl(), '/');
        $siteParts = parse_url($siteUrl) ?: [];
        $siteHost = isset($siteParts['host']) ? strtolower((string)$siteParts['host']) : null;
        $sitePath = $this->normalizePathPrefix($siteParts['path'] ?? '/');

        $primary = Craft::$app->getSites()->getPrimarySite();
        $primaryUrl = rtrim((string)$primary->getBaseUrl(), '/');
        $primaryHost = strtolower((string)(parse_url($primaryUrl, PHP_URL_HOST) ?: ''));

        // Distinct domain/subdomain → filter by hostname (covers multi-domain Craft). Keep the site's
        // path too, so sites under `/de/` and `/fr/` on the same other domain stay apart.
        // A primary site without URLs has no domain to share, so compare with the other sites instead.
        $isOtherHost = $primary->hasUrls
            ? $siteHost && $primaryHost && strcasecmp($siteHost, $primaryHost) !== 0
            : $siteHost && $this->_hasSiteOnOtherHost($site, $siteHost);

        if ($isOtherHost) {
            return [
                'hostname' => $siteHost,
                'pathPrefix' => $sitePath,
            ];
        }

        // A site at the root of its own host (typically the primary site when the other sites use
        // other domains) has no path to filter on, but its hostname still separates its traffic.
        if ($siteHost && $sitePath === null && $this->_hostSeparatesSite($site, $siteHost)) {
            return [
                'hostname' => $siteHost,
                'pathPrefix' => null,
            ];
        }

        // Shared root URL → path-prefix filter (e.g. /en, /fr).
        return [
            'hostname' => null,
            'pathPrefix' => $sitePath,
        ];
    }

    /**
     * Whether a hostname filter separates the site's traffic from the other sites' traffic. Another
     * site with URLs (enabled or not) must be on a different host, and none may share this host.
     * With no other site there's nothing to separate, so the scope stays unfiltered as before.
     */
    private function _hostSeparatesSite(Site $site, string $host): bool
    {
        $hasSiteOnOtherHost = false;

        foreach (Craft::$app->getSites()->getAllSites(true) as $otherSite) {
            if ($otherSite->id === $site->id || !$otherSite->hasUrls) {
                continue;
            }

            $otherHost = parse_url((string)$otherSite->getBaseUrl(), PHP_URL_HOST);

            // A host-less base URL (such as `@web/de/` in a console request) may be on this host.
            if (!is_string($otherHost) || strcasecmp($otherHost, $host) === 0) {
                return false;
            }

            $hasSiteOnOtherHost = true;
        }

        return $hasSiteOnOtherHost;
    }

    /**
     * Whether another site with URLs is on a different host. An unresolved host counts as unknown, not different, since
     * it may be this one.
     */
    private function _hasSiteOnOtherHost(Site $site, string $host): bool
    {
        $hasSiteOnOtherHost = false;

        foreach (Craft::$app->getSites()->getAllSites(true) as $otherSite) {
            if ($otherSite->id === $site->id || !$otherSite->hasUrls) {
                continue;
            }

            $otherHost = parse_url((string)$otherSite->getBaseUrl(), PHP_URL_HOST);

            if (!is_string($otherHost)) {
                return false;
            }

            if (strcasecmp($otherHost, $host) !== 0) {
                $hasSiteOnOtherHost = true;
            }
        }

        return $hasSiteOnOtherHost;
    }
}
