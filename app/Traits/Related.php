<?php

namespace App\Traits;

use Hleb\Static\Request;

trait Related
{
    private function relatedPost(): string
    {
        $data = Request::getParsedBody();
        $json_post = $data['post_select'] ?? false;

        if (!is_string($json_post) || $json_post === '') {
            return '';
        }

        $arr_post = json_decode($json_post, true);
        if (!is_array($arr_post)) {
            return '';
        }

        $ids = [];
        foreach ($arr_post as $value) {
            $id = is_array($value) ? ($value['id'] ?? 0) : $value;
            if (is_scalar($id) && (int)$id > 0) {
                $ids[] = (int)$id;
            }
        }

        return implode(',', array_slice(array_unique($ids), 0, 20));
    }
}
