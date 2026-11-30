<?php

declare(strict_types=1);

namespace App\Models;

use Hleb\Base\Model;
use Hleb\Static\DB;
use App\Services\Sorting;
use App\Traits\PostQueryTrait;

class FeedModel extends Model
{
    use PostQueryTrait;

    public const LIMIT = 15;

    private const HOME_TYPES = [
        'feed', 'question', 'post', 'article', 'note', 'all', 'deleted'
    ];

    private const FACET_TYPES = [
        'facet.feed', 'facet.feed.topic', 'question', 'post', 'article', 'note', 'recommend', 'top'
    ];

    private const SHEETS = [
        'facet.feed', 'facet.feed.topic', 'question', 'article',
        'post', 'note', 'recommend', 'web.feed', 'profile.posts'
    ];

    public static function home(array $signed, int $page, string $type = 'feed'): array|false
    {
        if (!in_array($type, self::HOME_TYPES, true)) {
            throw new \InvalidArgumentException("Invalid feed type: $type");
        }

        $user_id      = (int) self::container()->user()->id();
        $trust_level  = (int) self::container()->user()->tl();
        $nsfw_enabled = (bool) self::container()->user()->nsfw();
        [$display, $displayParams] = self::homeDisplay($type);
        $sort         = Sorting::day($type);
        $dateCond     = Sorting::getDateCondition();
        $start        = ($page - 1) * self::LIMIT;

        $sql = self::buildBaseSelect();
        $conditions = self::buildBaseConditions($trust_level, $nsfw_enabled, $dateCond, $type);
        $conditions[] = $display;

        $params = array_merge([
            'uid'         => $user_id,
            'uid2'        => $user_id,
            'trust_level' => $trust_level,
        ], $displayParams, self::visibilityParams($user_id));

        $sql .= " WHERE " . implode(' AND ', $conditions);

        $sql = self::addIgnoredFilter($sql, $params, $user_id);

        if ($type !== 'all' && $user_id) {
            $result = self::addSubscriptionFilter($sql, $params, $signed);
            if ($result === false) return false;
            $sql = $result;
        }

        $sql .= " $sort LIMIT :start, :limit";
        $params['start'] = (int) $start;
        $params['limit'] = self::LIMIT;

        $posts = DB::run($sql, $params)->fetchAll(\PDO::FETCH_ASSOC);

        return self::fetchFacets($posts) ?: false;
    }

    public static function homeCount(array $signed, string $type = 'feed'): int
    {
        if (!in_array($type, self::HOME_TYPES, true)) {
            throw new \InvalidArgumentException("Invalid feed type: $type");
        }

        $user_id      = (int) self::container()->user()->id();
        $trust_level  = (int) self::container()->user()->tl();
        $nsfw_enabled = (bool) self::container()->user()->nsfw();
        [$display, $displayParams] = self::homeDisplay($type);
        $dateCond     = Sorting::getDateCondition();

        $conditions = self::buildBaseConditions($trust_level, $nsfw_enabled, $dateCond, $type);
        $conditions[] = $display;

        $sql = "SELECT COUNT(p.post_id) FROM posts p WHERE " . implode(' AND ', $conditions);
        $params = array_merge(['trust_level' => $trust_level], $displayParams, self::visibilityParams($user_id));

        $sql = self::addIgnoredFilter($sql, $params, $user_id);

        if ($type !== 'all' && $user_id) {
            $result = self::addSubscriptionFilter($sql, $params, $signed);
            if ($result === false) return 0;
            $sql = $result;
        }

        return (int) DB::run($sql, $params)->fetchColumn();
    }

    public static function facet(int $page, int $limit, string $type, string $slug, string $topic = ''): array
    {
        return self::feed($page, $limit, self::facetSheet($type), $slug, $topic);
    }

    public static function facetCount(string $type, string $slug, string $topic = ''): int
    {
        return self::feedCount(self::facetSheet($type), $slug, $topic);
    }

    public static function domain(int $page, int $limit, string $domain): array
    {
        return self::feed($page, $limit, 'web.feed', $domain);
    }

    public static function domainCount(string $domain): int
    {
        return self::feedCount('web.feed', $domain);
    }

    public static function profile(int $page, int $limit, int $user_id): array
    {
        return self::feed($page, $limit, 'profile.posts', $user_id);
    }

    public static function profileCount(int $user_id): int
    {
        return self::feedCount('profile.posts', $user_id);
    }

    public static function getSubscription(): array
    {
        $sql = "SELECT facet_id                  
                FROM facets 
                INNER JOIN facets_signed fs ON fs.signed_facet_id = facets.facet_id 
                WHERE fs.signed_user_id = :id 
                    AND facets.facet_type IN ('topic', 'blog')
                ORDER BY facets.facet_id DESC";

        return DB::run($sql, ['id' => self::container()->user()->id()])->fetchAll();
    }

    private static function facetSheet(string $type): string
    {
        if (!in_array($type, self::FACET_TYPES, true)) {
            throw new \InvalidArgumentException("Invalid facet type: $type");
        }

        return $type === 'top' ? 'facet.feed' : $type;
    }

    private static function homeDisplay(string $type): array
    {
        $countLike = (int) config('feed', 'countLike');

        return match ($type) {
            'question', 'post', 'article', 'note'
                => [
                    "p.post_type = :type",
                    ['type' => $type]
                ],
            'deleted'
                => ["p.post_is_deleted = 1", []],
            'all'
                => ["1=1", []],
            default => self::container()->user()->active()
                ? ["1=1", []]
                : ["p.post_votes >= :countLike", ['countLike' => $countLike]],
        };
    }

    private static function feed(int $page, int $limit, string $sheet, string|int $slug, string $topic = ''): array
    {
        if (!in_array($sheet, self::SHEETS, true)) {
            throw new \InvalidArgumentException("Invalid sheet type: $sheet");
        }

        $user_id     = (int) self::container()->user()->id();
        $trust_level = $user_id === 0 ? 0 : (int) self::container()->user()->tl();
        $sort        = Sorting::day($sheet);
        $dateCond    = Sorting::getDateCondition();
        $start       = ($page - 1) * $limit;

        $sql = self::buildBaseSelect();
        $conditions = self::buildBaseConditions($trust_level, (bool) self::container()->user()->nsfw(), $dateCond);

        $params = [
            'uid'         => $user_id,
            'uid2'        => $user_id,
            'trust_level' => $trust_level,
        ];

        $params = array_merge($params, self::visibilityParams($user_id));

        $feedData = self::buildFeedSpecificConditions($sheet, $slug, $topic);
        $conditions = array_merge($conditions, $feedData['conditions']);
        $params = array_merge($params, $feedData['params']);

        $sql .= " " . $feedData['joins'] . " WHERE " . implode(' AND ', $conditions);
        $sql .= " $sort LIMIT :start, :limit";

        $params['start'] = (int) $start;
        $params['limit'] = (int) $limit;

        $posts = DB::run($sql, $params)->fetchAll(\PDO::FETCH_ASSOC);

        return self::fetchFacets($posts);
    }

    private static function feedCount(string $sheet, string|int $slug, string $topic = ''): int
    {
        if (!in_array($sheet, self::SHEETS, true)) {
            throw new \InvalidArgumentException("Invalid sheet type: $sheet");
        }

        $user_id     = (int) self::container()->user()->id();
        $trust_level = $user_id === 0 ? 0 : (int) self::container()->user()->tl();
        $dateCond    = Sorting::getDateCondition();

        $conditions = self::buildBaseConditions($trust_level, (bool) self::container()->user()->nsfw(), $dateCond);

        $params = [
            'trust_level' => $trust_level,
        ];

        $params = array_merge($params, self::visibilityParams($user_id));

        $feedData = self::buildFeedSpecificConditions($sheet, $slug, $topic);
        $conditions = array_merge($conditions, $feedData['conditions']);
        $params = array_merge($params, $feedData['params']);

        $sql = "SELECT COUNT(p.post_id) FROM posts p " . $feedData['joins'] . " WHERE " . implode(' AND ', $conditions);

        return (int) DB::run($sql, $params)->fetchColumn();
    }
}
