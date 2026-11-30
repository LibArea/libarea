<?php

declare(strict_types=1);

use Symfony\Component\DomCrawler\Crawler;

class URLScraper
{
    private const MAX_BODY_SIZE = 1048576;

    public static function get(string $url): array
    {
        $empty = ['title' => null, 'description' => null, 'image' => null];

        if (!self::isAllowedUrl($url)) {
            return $empty;
        }

        $client = new \GuzzleHttp\Client([
            'timeout' => 5,
            'connect_timeout' => 3,
            'allow_redirects' => [
                'max' => 3,
                'strict' => true,
                'referer' => false,
                'protocols' => ['http', 'https'],
                'on_redirect' => static function ($request, $response, $uri): void {
                    if (!URLScraper::isAllowedUrl((string)$uri)) {
                        throw new \RuntimeException('Redirect to a forbidden address');
                    }
                },
            ],
            'headers' => [
                'User-Agent' => 'Mozilla/5.0 (compatible; LibAreaBot/1.0)',
                'Accept' => 'text/html,application/xhtml+xml',
            ],
        ]);

        try {
            $response = $client->get($url);
            $html = (string) $response->getBody();
        } catch (\Throwable $e) {
            return $empty;
        }

        if ($html === '') {
            return $empty;
        }

        $crawler = new Crawler(substr($html, 0, self::MAX_BODY_SIZE));

        $titleNode          = $crawler->filter('title');
        $descriptionNode    = $crawler->filter('meta[name="description"]');
        $imageNode          = $crawler->filter('meta[property="og:image"]');

        $title = $titleNode->count() ? $titleNode->first()->text() : null;
        $description = $descriptionNode->count() ? $descriptionNode->first()->attr('content') : null;
        $image = $imageNode->count() ? $imageNode->first()->attr('content') : null;

        return [
            'title'       => $title,
            'description' => $description,
            'image'       => $image
        ];
    }

    /**
     * Only public http(s) hosts are allowed. Private, loopback and
     * link-local addresses are rejected both as literal IPs and via DNS.
     */
    public static function isAllowedUrl(string $url): bool
    {
        $parts = parse_url($url);

        if (!$parts || empty($parts['host'])) {
            return false;
        }

        $scheme = strtolower($parts['scheme'] ?? '');
        if (!in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        $host = strtolower(trim($parts['host'], '[]'));

        if ($host === '' || $host === 'localhost' || str_ends_with($host, '.localhost')) {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $ips = [$host];
        } else {
            $ips = gethostbynamel($host);
            if (!$ips) {
                return false;
            }
        }

        foreach ($ips as $ip) {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }
        }

        return true;
    }
}
