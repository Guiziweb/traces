<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Api;

use Guiziweb\Traces\Api\Connection;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Connection::class)]
final class ConnectionTest extends TestCase
{
    public function testItSplitsThePathIntoSegments(): void
    {
        self::assertSame(['organization', 'repositories'], Connection::Repositories->segments());
        self::assertSame(['repository', 'pullRequests'], Connection::PullRequests->segments());
        self::assertSame(['repository', 'issues'], Connection::Issues->segments());
    }
}
