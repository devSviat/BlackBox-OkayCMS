<?php

namespace Modules\Sviat\BlackBox;

use Okay\Core\Design;
use Okay\Core\EntityFactory;
use Okay\Core\Request;
use Okay\Modules\Sviat\BlackBox\Entities\BlackBoxCacheEntity;
use Okay\Modules\Sviat\BlackBox\Extenders\BackendExtender;
use Okay\Modules\Sviat\BlackBox\Helpers\BlackBoxApiHelper;
use PHPUnit\Framework\TestCase;

/**
 * Без API-ключа (або коли API не відповів і кеш не записався) картка замовлення
 * має відкритися без блоку BlackBox, а не повторювати пошук у кеші без кінця.
 */
class OrderInfoWithoutCacheTest extends TestCase
{
    public function testOrderPageOpensWhenLookupWritesNoCache(): void
    {
        $cache = $this->createStub(BlackBoxCacheEntity::class);
        $lookups = 0;
        $cache->method('findOne')->willReturnCallback(function () use (&$lookups) {
            if (++$lookups > 5) {
                throw new \RuntimeException('cache looked up in a loop');
            }
            return null;
        });

        $entityFactory = $this->createStub(EntityFactory::class);
        $entityFactory->method('get')->willReturn($cache);

        $apiHelper = $this->createStub(BlackBoxApiHelper::class);
        $apiHelper->method('lookup')->willReturn(null);

        $assigned = [];
        $design = $this->createStub(Design::class);
        $design->method('assign')->willReturnCallback(function ($name, $value) use (&$assigned, $design) {
            $assigned[$name] = $value;
            return $design;
        });

        $extender = new BackendExtender((new \ReflectionClass(Request::class))->newInstanceWithoutConstructor(), $entityFactory, $design, $apiHelper);
        $extender->getBlackBoxOrderInfo((object) ['phone' => '0000000001', 'last_name' => 'Шевченко']);

        self::assertSame(3, $lookups, "get, update, get once more — no loop");
        self::assertNull($assigned['blackbox_result'] ?? null);
        self::assertNull($assigned['clientInfo'] ?? null);
    }
}
