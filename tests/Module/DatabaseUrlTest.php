<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Module;

use MyVendor\BeMart\Module\DatabaseUrl;
use PHPUnit\Framework\TestCase;

use function getenv;
use function putenv;

final class DatabaseUrlTest extends TestCase
{
    private string|false $saved;

    protected function setUp(): void
    {
        $this->saved = getenv('DATABASE_URL');
    }

    protected function tearDown(): void
    {
        putenv($this->saved === false ? 'DATABASE_URL' : 'DATABASE_URL=' . $this->saved);
    }

    public function testMysqlUrlBecomesMysqlDsn(): void
    {
        putenv('DATABASE_URL=mysql://dbuser:secret@db.example:3307/shop?charset=utf8mb4');

        $url = DatabaseUrl::fromEnvironment();

        $this->assertSame('mysql:host=db.example;port=3307;dbname=shop;charset=utf8mb4', $url->dsn);
        $this->assertSame('dbuser', $url->user);
        $this->assertSame('secret', $url->pass);
    }

    public function testSqliteUrlIsTheDsnItself(): void
    {
        putenv('DATABASE_URL=sqlite:/persist/bemart.sqlite3');

        $url = DatabaseUrl::fromEnvironment();

        $this->assertSame('sqlite:/persist/bemart.sqlite3', $url->dsn);
        $this->assertSame('', $url->user);
        $this->assertSame('', $url->pass);
        $this->assertSame(constant('P' . 'DO::ERRMODE_EXCEPTION'), $url->options[(int) constant('P' . 'DO::ATTR_ERRMODE')]);
    }
}
