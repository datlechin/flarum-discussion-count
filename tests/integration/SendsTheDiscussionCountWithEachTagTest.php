<?php

/*
 * This file is part of datlechin/flarum-discussion-count.
 *
 * Copyright (c) 2026 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\DiscussionCount\Tests\integration;

use Flarum\Tags\Tag;
use Flarum\Testing\integration\TestCase;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;

/**
 * The counts are read from the tags the frontend already loads, so these
 * requests are the ones the sidebar and the tags page make.
 */
class SendsTheDiscussionCountWithEachTagTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('flarum-tags', 'datlechin-discussion-count');

        $this->prepareDatabase([
            Tag::class => [
                ['id' => 1, 'name' => 'General', 'slug' => 'general', 'is_primary' => true, 'position' => 0, 'parent_id' => null],
                ['id' => 2, 'name' => 'Help', 'slug' => 'help', 'is_primary' => true, 'position' => 0, 'parent_id' => 1],
                ['id' => 3, 'name' => 'News', 'slug' => 'news', 'is_primary' => true, 'position' => 1, 'parent_id' => null],
            ],
        ]);
    }

    #[Test]
    public function the_sidebar_gets_the_count_of_each_tag(): void
    {
        $this->startDiscussion([1]);
        $this->startDiscussion([1]);
        $this->startDiscussion([3]);

        $response = $this->send($this->request('GET', '/api'));

        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());
        $this->assertSame(['1' => 2, '3' => 1], $this->counts($this->decode($response)['included']));
    }

    #[Test]
    public function the_tags_page_gets_the_count_of_each_child_tag(): void
    {
        $this->startDiscussion([1, 2]);
        $this->startDiscussion([1]);

        $response = $this->send(
            $this->request('GET', '/api/tags')->withQueryParams(['include' => 'children,lastPostedDiscussion,parent'])
        );

        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());

        $body = $this->decode($response);

        $this->assertSame(['1' => 2, '2' => 1, '3' => 0], $this->counts([...$body['data'], ...$body['included']]));
    }

    /**
     * As the admin, who is not held back by the flood limit between posts.
     *
     * @param  list<int>  $tagIds
     */
    private function startDiscussion(array $tagIds): void
    {
        $response = $this->send($this->request('POST', '/api/discussions', [
            'authenticatedAs' => 1,
            'json' => [
                'data' => [
                    'type' => 'discussions',
                    'attributes' => ['title' => 'A discussion', 'content' => 'Some content.'],
                    'relationships' => [
                        'tags' => ['data' => array_map(fn (int $id) => ['type' => 'tags', 'id' => (string) $id], $tagIds)],
                    ],
                ],
            ],
        ]));

        $this->assertSame(201, $response->getStatusCode(), (string) $response->getBody());
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(ResponseInterface $response): array
    {
        return json_decode((string) $response->getBody(), true);
    }

    /**
     * @param  list<array<string, mixed>>  $resources
     * @return array<string, int>
     */
    private function counts(array $resources): array
    {
        $counts = [];

        foreach ($resources as $resource) {
            if ($resource['type'] === 'tags') {
                $counts[$resource['id']] = $resource['attributes']['discussionCount'];
            }
        }

        ksort($counts);

        return $counts;
    }
}
