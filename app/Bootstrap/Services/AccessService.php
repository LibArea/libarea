<?php

namespace App\Bootstrap\Services;

use App\Bootstrap\Services\Access\Checks;

class AccessService implements AccessInterface
{
    public function author(string $type, array|bool $parameters): bool
    {
        return Checks::authorContent($type, $parameters);
    }

    public function postAuthor(array $info_type, int $blog_user_id): bool
    {
        return Checks::postAuthorAndTeam($info_type, $blog_user_id);
    }

    public function limitTl(int $tl): bool
    {
        return Checks::limitsLevel($tl);
    }

    public function postingFrequency(string $type)
    {
        return Checks::postingFrequency($type);
    }

    public function limitTime(string $adding_time, int $limit_time)
    {
        return Checks::limitTime($adding_time, $limit_time);
    }

    public function auditContent(string $type_content, array $content)
    {
        return Checks::auditContent($type_content, $content);
    }

    public function hiddenPost(array $content)
    {
        return Checks::hiddenPost($content);
    }
}
