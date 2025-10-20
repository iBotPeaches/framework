<?php

namespace Illuminate\Tests\Integration\Cache;

use Illuminate\Foundation\Testing\Concerns\InteractsWithRedis;
use Illuminate\Support\Facades\Cache;
use Orchestra\Testbench\TestCase;

class RedisPruneStaleTagsCommandTest extends TestCase
{
    use InteractsWithRedis;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpRedis();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->tearDownRedis();
    }

    public function testPruneStaleTagsCommandRemovesStaleEntries()
    {
        Cache::store('redis')->clear();
        Cache::store('redis')->tags(['people', 'author'])->put('person-1', 'Sally', 1);
        Cache::store('redis')->tags(['people', 'artist'])->put('person-2', 'John', 1);

        sleep(2);

        // Add a non-stale entry
        Cache::store('redis')->tags(['people', 'author'])->put('person-3', 'Jennifer', 5);

        $this->artisan('cache:prune-stale-tags', ['store' => 'redis'])
            ->assertSuccessful()
            ->expectsOutputToContain('Stale cache tags pruned successfully');
        $this->assertNull(Cache::store('redis')->tags(['people', 'author'])->get('person-1'));
        $this->assertNull(Cache::store('redis')->tags(['people', 'artist'])->get('person-2'));
        $this->assertEquals('Jennifer', Cache::store('redis')->tags(['people', 'author'])->get('person-3'));
    }

    public function testPruneStaleTagsCommandWithDefaultStore()
    {
        Cache::store('redis')->clear();
        Cache::store('redis')->tags(['votes'])->put('vote-1', 100, 1);

        sleep(2);

        // Add a non-stale entry
        Cache::store('redis')->tags(['votes'])->put('vote-2', 200, 5);

        $this->artisan('cache:prune-stale-tags')
            ->assertSuccessful()
            ->expectsOutputToContain('Stale cache tags pruned successfully');
        $this->assertNull(Cache::store('redis')->tags(['votes'])->get('vote-1'));
        $this->assertEquals(200, Cache::store('redis')->tags(['votes'])->get('vote-2'));
    }

    public function testPruneStaleTagsCommandFailsForNonRedisStore()
    {
        $this->artisan('cache:prune-stale-tags', ['store' => 'array'])
            ->assertFailed()
            ->expectsOutputToContain('Pruning cache tags is only necessary when using Redis');
    }
}
