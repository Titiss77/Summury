<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/** @internal */
#[\PHPUnit\Framework\Attributes\CoversNothing]
final class UserFavoritesDatabaseTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    public function testSameCardCanBeFavoritedByDifferentUsers(): void
    {
        $db = db_connect();
        $now = date('Y-m-d H:i:s');

        $this->assertTrue($db->table('user_favorites')->insert([
            'user_id' => 101,
            'item_id' => 9001,
            'created_at' => $now,
        ]));
        $this->assertTrue($db->table('user_favorites')->insert([
            'user_id' => 202,
            'item_id' => 9001,
            'created_at' => $now,
        ]));

        $userOne = $db->table('user_favorites')
            ->where('user_id', 101)
            ->get()->getResultArray();
        $userTwo = $db->table('user_favorites')
            ->where('user_id', 202)
            ->get()->getResultArray();

        $this->assertCount(1, $userOne);
        $this->assertCount(1, $userTwo);
        $this->assertSame(9001, (int) $userOne[0]['item_id']);
        $this->assertSame(9001, (int) $userTwo[0]['item_id']);
    }

    public function testDeletingFavoriteForOneUserDoesNotAffectAnother(): void
    {
        $db = db_connect();
        $now = date('Y-m-d H:i:s');

        foreach ([101, 202] as $userId) {
            $this->assertTrue($db->table('user_favorites')->insert([
                'user_id' => $userId,
                'item_id' => 9002,
                'created_at' => $now,
            ]));
        }

        $this->assertTrue($db->table('user_favorites')
            ->where('user_id', 101)
            ->where('item_id', 9002)
            ->delete());

        $this->assertSame(0, $db->table('user_favorites')
            ->where('user_id', 101)
            ->where('item_id', 9002)
            ->countAllResults());
        $this->assertSame(1, $db->table('user_favorites')
            ->where('user_id', 202)
            ->where('item_id', 9002)
            ->countAllResults());
    }

    public function testUniqueKeyPreventsDuplicateFavoriteForSameUser(): void
    {
        $db = db_connect();
        $row = [
            'user_id' => 303,
            'item_id' => 9003,
            'created_at' => date('Y-m-d H:i:s'),
        ];

        $this->assertTrue($db->table('user_favorites')->insert($row));
        $duplicateRejected = false;
        try {
            $db->table('user_favorites')->insert($row);
        } catch (\\Throwable) {
            $duplicateRejected = true;
        }
        $this->assertTrue($duplicateRejected);
        $this->assertSame(1, $db->table('user_favorites')
            ->where('user_id', 303)
            ->where('item_id', 9003)
            ->countAllResults());
    }
}
