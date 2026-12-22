<?php

declare(strict_types=1);

namespace Genie\Authorization\Tests;

use Genie\Authorization\Tests\Fixtures\Article;
use Genie\Authorization\Tests\Fixtures\User;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;

class OwnershipTest extends TestCase
{
    #[Test]
    public function it_checks_ownership_through_the_requested_relationship(): void
    {
        $user = User::query()->create(['name' => 'Owner']);
        $article = Article::query()->create([
            'user_id' => $user->getKey(),
            'title' => 'Owned article',
        ]);

        self::assertTrue($user->owns($article, 'user'));
    }

    #[Test]
    public function it_rejects_a_resource_owned_by_another_user(): void
    {
        $owner = User::query()->create(['name' => 'Owner']);
        $other = User::query()->create(['name' => 'Other']);
        $article = Article::query()->create([
            'user_id' => $owner->getKey(),
            'title' => 'Owned article',
        ]);

        self::assertFalse($other->owns($article, 'user'));
    }

    #[Test]
    public function it_rejects_a_resource_without_an_owner(): void
    {
        $user = User::query()->create(['name' => 'User']);
        $article = Article::query()->create([
            'user_id' => null,
            'title' => 'Unassigned article',
        ]);

        self::assertFalse($user->owns($article, 'user'));
    }

    #[Test]
    public function it_throws_when_the_owner_relationship_does_not_exist(): void
    {
        $user = User::query()->create(['name' => 'User']);
        $article = Article::query()->create(['title' => 'Article']);

        $this->expectException(InvalidArgumentException::class);
        $user->owns($article, 'owner');
    }
}
