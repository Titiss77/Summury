<?php

declare(strict_types=1);

use App\Libraries\FavoriteStore;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class FavoriteStoreTest extends CIUnitTestCase
{
    protected $databaseConnection;

    protected function setUp(): void
    {
        parent::setUp();

        $this->databaseConnection = db_connect();
        $table = $this->databaseConnection->prefixTable('user_favorites');
        $this->databaseConnection->query('DROP TABLE IF EXISTS '.$table);
        $this->databaseConnection->query(
            'CREATE TABLE '.$table.' (
                user_id INTEGER NOT NULL,
                item_id INTEGER NOT NULL,
                created_at VARCHAR(19) NOT NULL,
                PRIMARY KEY (user_id, item_id)
            )'
        );
    }

    protected function tearDown(): void
    {
        $this->databaseConnection->query('DROP TABLE IF EXISTS '.$this->databaseConnection->prefixTable('user_favorites'));
        parent::tearDown();
    }

    public function testFavoritesAreIsolatedBetweenUsers(): void
    {
        $store = new FavoriteStore($this->databaseConnection);

        $this->assertTrue($store->setForUser(12, 101, true));
        $this->assertTrue($store->setForUser(34, 101, true));
        $this->assertTrue($store->setForUser(12, 202, true));

        $this->assertEqualsCanonicalizing([101, 202], $store->getForUser(12));
        $this->assertSame([101], $store->getForUser(34));

        $this->assertTrue($store->setForUser(12, 101, false));
        $this->assertSame([202], $store->getForUser(12));
        $this->assertSame([101], $store->getForUser(34));
    }

    public function testAddingAnExistingFavoriteIsIdempotent(): void
    {
        $store = new FavoriteStore($this->databaseConnection);

        $this->assertTrue($store->setForUser(12, 101, true));
        $this->assertTrue($store->setForUser(12, 101, true));
        $this->assertSame([101], $store->getForUser(12));

        $count = $this->databaseConnection->table('user_favorites')
            ->where('user_id', 12)
            ->where('item_id', 101)
            ->countAllResults()
        ;
        $this->assertSame(1, $count);
    }

    public function testInvalidIdentifiersCannotCreateFavorites(): void
    {
        $store = new FavoriteStore($this->databaseConnection);

        $this->assertFalse($store->setForUser(0, 101, true));
        $this->assertFalse($store->setForUser(12, 0, true));
        $this->assertSame([], $store->getForUser(0));
        $this->assertSame([], $store->getForUser(12));
    }
}
