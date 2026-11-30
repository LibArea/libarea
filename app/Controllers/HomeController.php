<?php

declare(strict_types=1);

namespace App\Controllers;

use Hleb\Static\Request;
use Hleb\Base\Controller;
use App\Models\{FeedModel, CommentModel};
use Meta, Html;

class HomeController extends Controller
{
    public function feed(): void     { $this->callIndex('feed'); }
    public function questions(): void{ $this->callIndex('question'); }
    public function posts(): void    { $this->callIndex('post'); }
    public function articles(): void { $this->callIndex('article'); }
    public function notes(): void    { $this->callIndex('note'); }
    public function all(): void      { $this->callIndex('all'); }
    public function deleted(): void  { $this->callIndex('deleted'); }

    private function callIndex(string $sheet): void
    {
        $subscription = FeedModel::getSubscription();
        $signed = array_column($subscription, 'facet_id');
        
        $page = Html::pageNumber();

        render(
            'home',
            [
                'meta' => Meta::home($sheet),
                'data' => [
                    'pagesCount'      => (int) ceil(FeedModel::homeCount($signed, $sheet) / FeedModel::LIMIT),
                    'pNum'            => $page,
                    'sheet'           => $sheet,
                    'type'            => 'main',
                    'topics'          => \App\Models\FacetModel::advice($subscription),
                    'latest_comments' => CommentModel::latestComments(6),
                    'contents'        => FeedModel::home($signed, $page, $sheet),
                ],
            ],
        );
    }

    public function scroll(): void
    {
        $type = Request::param('type')->value() == 'all' ? 'all' : 'main.feed';

        $subscription = FeedModel::getSubscription();
        $signed = array_column($subscription, 'facet_id');

        insert(
            '/content/publications/choice',
            [
                'data' => [
                    'pages'    => Html::pageNumber(),
                    'sheet'    => 'main.feed',
                    'contents' => FeedModel::home($signed, Html::pageNumber(), 'feed'),
                ]
            ]
        );
    }
}