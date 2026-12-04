<?php

namespace App\Tests;

use App\Entity\Category;
use App\Entity\Comment;
use App\Entity\Topic;
use App\Entity\User;
use App\Entity\Vote;
use PHPUnit\Framework\TestCase;
use Qameta\Allure\Attribute\DisplayName;
use Qameta\Allure\Attribute\Feature;

#[Feature('Entity relationships')]
final class EntityRelationshipsTest extends TestCase
{
    #[DisplayName('User roles are unique and include the default role')]
    public function testUserRolesAreUniqueAndAlwaysIncludeUser(): void
    {
        $user = (new User())->setEmail('alice@example.test')->setRoles(['ROLE_ADMIN', 'ROLE_USER', 'ROLE_ADMIN']);
        self::assertSame('alice@example.test', $user->getUserIdentifier());
        self::assertSame(['ROLE_ADMIN', 'ROLE_USER'], array_values($user->getRoles()));
    }

    #[DisplayName('Serialized users do not expose password hashes')]
    public function testSerializationDoesNotExposePasswordHash(): void
    {
        $user = (new User())->setPassword('secret-hash');
        self::assertStringNotContainsString('secret-hash', serialize($user));
    }

    #[DisplayName('User topics and comments stay consistent')]
    public function testUserTopicsAndCommentsRemainConsistent(): void
    {
        $user = new User();
        $topic = new Topic();
        $comment = new Comment();
        $user->addTopic($topic)->addTopic($topic)->addComment($comment)->addComment($comment);
        self::assertCount(1, $user->getTopics());
        self::assertCount(1, $user->getComments());
        self::assertSame($user, $topic->getAuthor());
        self::assertSame($user, $comment->getAuthor());
        $user->removeTopic($topic)->removeComment($comment);
        self::assertNull($topic->getAuthor());
        self::assertNull($comment->getAuthor());
    }

    #[DisplayName('Removing an old relationship preserves the new owner')]
    public function testRemovingOldRelationshipDoesNotClearNewOwner(): void
    {
        $old = new User();
        $new = new User();
        $topic = new Topic();
        $old->addTopic($topic);
        $new->addTopic($topic);
        $old->removeTopic($topic);
        self::assertSame($new, $topic->getAuthor());
    }

    #[DisplayName('Category, comment and vote relationships stay consistent')]
    public function testCategoryChildrenAndCommentRelationships(): void
    {
        $parent = new Category();
        $child = new Category();
        $parent->addChild($child)->addChild($child);
        self::assertCount(1, $parent->getChildren());
        self::assertSame($parent, $child->getParent());
        $parent->removeChild($child);
        self::assertNull($child->getParent());

        $topic = new Topic();
        $comment = new Comment();
        $reply = new Comment();
        $vote = new Vote();
        $topic->addComment($comment)->addComment($comment);
        $comment->addAnswer($reply)->addAnswer($reply)->addVote($vote)->addVote($vote);
        self::assertCount(1, $topic->getComments());
        self::assertCount(1, $comment->getAnswers());
        self::assertCount(1, $comment->getVotes());
        self::assertSame($topic, $comment->getTopic());
        self::assertSame($comment, $reply->getParent());
        self::assertSame($comment, $vote->getComment());
        $topic->removeComment($comment);
        $comment->removeAnswer($reply)->removeVote($vote);
        self::assertNull($comment->getTopic());
        self::assertNull($reply->getParent());
        self::assertNull($vote->getComment());
    }
}
