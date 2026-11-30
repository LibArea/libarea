<?php

declare(strict_types=1);

namespace App\Models\User;

use Hleb\Base\Model;
use Hleb\Static\DB;

class UserModel extends Model
{
    public static function get(int|string $params, string $name = 'id')
    {
        $sort = ($name === 'id') ? "id = :params" : "login = :params";
        $sql = "SELECT 
                    id,
                    login,
                    name,
                    whisper,
                    activated,
                    limiting_mode,
                    scroll,
                    reg_ip,
                    email,
                    avatar,
                    trust_level,
                    cover_art,
                    color,
                    template,
                    lang,
                    invitation_available,
                    about,
                    website,
                    location,
                    public_email,
                    github,
                    skype,
                    telegram,
                    vk,
                    created_at,
                    updated_at,
                    my_post,
                    ban_list,
                    nsfw,
					post_design,
                    hits_count,
                    up_count,
                    is_deleted 
                        FROM users WHERE $sort";

        return DB::run($sql, ['params' => $params])->fetch();
    }

    public static function setLogAgent(array $params)
    {
        $sql = "INSERT INTO users_agent_logs(user_id, user_browser, user_os, user_ip) 
                    VALUES(:user_id, :user_browser, :user_os, :user_ip)";

        return DB::run($sql, $params);
    }

    public static function create(array $params)
    {
        $sql = "INSERT INTO users(login, 
                                    email,
                                    template,
                                    lang,
                                    whisper,
                                    password, 
                                    limiting_mode, 
                                    activated, 
                                    reg_ip, 
                                    reg_device_id, 
                                    trust_level, 
                                    invitation_id) 
                                    
                            VALUES(:login, 
                                    :email, 
                                    :template,
                                    :lang,
                                    :whisper,
                                    :password, 
                                    :limiting_mode, 
                                    :activated, 
                                    :reg_ip, 
                                    :reg_device_id, 
                                    :trust_level, 
                                    :invitation_id)";

        DB::run($sql, $params);

        $sql_last_id =  DB::run("SELECT LAST_INSERT_ID() as last_id")->fetch();

        return $sql_last_id['last_id'];
    }


    public static function getUsersAll(int $page, int $limit, string $type): array|false
    {
        $user_id = self::container()->user()->id();
        $sort = ($type == 'new') ? "ORDER BY created_at DESC" : "ORDER BY id = $user_id DESC, avatar ASC";

        $start  = ($page - 1) * $limit;
        $sql = "SELECT  
                    id,
                    login,
                    email,
                    name,
                    avatar,
                    created_at,
                    whisper,
                    updated_at,
                    whisper,
                    trust_level,
                    activated,
                    invitation_id,
                    limiting_mode,
                    reg_ip,
                    ban_list,
                    is_deleted
                        FROM users 
                            WHERE is_deleted != 1 and ban_list != 1
                                $sort
                                    LIMIT :start, :limit";

        return DB::run($sql, ['start' => $start, 'limit' => $limit])->fetchAll();
    }

    public static function getUsersAllCount(): int
    {
        return (int)DB::run("SELECT COUNT(*) FROM users WHERE ban_list = 0")->fetchColumn();
    }

    public static function getShortByIds(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $ids),
            static fn(int $id): bool => $id > 0
        )));

        if (empty($ids)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $sql = "SELECT id, login, avatar, is_deleted FROM users WHERE id IN ($placeholders)";

        $result = [];
        foreach (DB::run($sql, $ids)->fetchAll() as $row) {
            $result[(int)$row['id']] = $row;
        }

        return $result;
    }

    // Profile views
    // Просмотры профиля
    public static function userHits(int $user_id)
    {
        $sql = "UPDATE users SET hits_count = (hits_count + 1) WHERE id = :user_id";

        return  DB::run($sql, ['user_id' => $user_id]);
    }

    /**
     * For bookmarks: posts, comments and sites
     * Для закладок: посты, комментарии и сайты
     *
     * @param [type] $tag_id
     * @return array|false
     */
    public static function userFavorite($tag_id): array|false
    {
        $user_id = self::container()->user()->id();

        $tag = '';
        if ($tag_id) $tag = 'AND fol.id = ' . $tag_id;

        $sql = "SELECT 
                    fav.id,
                    fav.user_id, 
                    fav.action_type,
                    fav.tid,
                    fol.id as tag_id,
                    fol.title as tag_title,
                    post_id,
                    post_title,
                    post_slug,
					post_type,
					post_content,
                    comment_id,
                    comment_post_id,
                    comment_content
                        FROM favorites fav
                            LEFT JOIN posts ON post_id = fav.tid AND fav.action_type = 'post'
                            LEFT JOIN comments ON comment_id = fav.tid AND fav.action_type = 'comment'
                              LEFT JOIN folders_relation fr ON fr.tid = fav.tid
                              LEFT JOIN folders fol ON folder_id = fol.id AND fol.user_id = :uid2
                                WHERE fav.action_type != 'website' AND post_is_deleted = 0 AND fav.user_id = :user_id $tag ORDER BY fav.id DESC LIMIT 100";

        return DB::run($sql, ['user_id' => $user_id, 'uid2' => $user_id])->fetchAll();
    }

    /**
     * Draft page
     * Страница черновиков
     *
     * @return array|false
     */
    public static function userDraftPosts(): array|false
    {
        $sql = "SELECT
                   post_id,
                   post_title,
                   post_slug,
					post_type,
                   post_user_id,
                   post_draft,
                   post_is_deleted,
                   post_date,
                   id, 
                   login,
                   name,
                   avatar
                       FROM posts
                        LEFT JOIN users ON id = post_user_id
                           WHERE id = :user_id 
                            AND post_draft = 1 AND post_is_deleted = 0
                                ORDER BY post_id DESC";

        return DB::run($sql, ['user_id' => self::container()->user()->id()])->fetchAll();
    }

    /**
     * Amount of member content
     * оличество контента участника
     *
     * @return array|false
     */
    public static function contentCount($user_id, $type = 0)
    {
        $condition = $type === 'remote' ? 1 : 0;

        $sql = "SELECT 
                    (SELECT COUNT(post_id) FROM posts WHERE post_user_id = $user_id and post_draft = 0 and post_is_deleted = $condition) AS count_posts,
                  
                    (SELECT COUNT(comment_id) FROM comments 
                        LEFT JOIN posts ON comment_post_id = post_id
                            WHERE comments.comment_user_id = $user_id and comments.comment_is_deleted = $condition 
                                AND posts.post_is_deleted = $condition AND posts.post_tl = 0 AND posts.post_hidden = 0) AS count_comments";

        return DB::run($sql)->fetch();
    }

    // Has the user been deleted?
    // Удален ли пользователь?
    public static function isDeleted($user_id)
    {
        $sql = "SELECT id, is_deleted FROM users WHERE id = :user_id AND is_deleted = 1";

        return DB::run($sql, ['user_id' => $user_id])->fetch();
    }
}
