<?php

declare(strict_types=1);

namespace OpenColibri\Starter\Core\Tests\Unit\Util;

use OpenColibri\Starter\Core\App;
use OpenColibri\Starter\Core\Util\Entity;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

#[CoversClass(Entity::class)]
final class EntityTest extends TestCase
{
    private string $root;

    private Filesystem $filesystem;

    private App $app;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/castor-entity-' . uniqid('', true);
        $this->filesystem = new Filesystem();
        $this->filesystem->mkdir($this->root);
        $this->app = new App('app', $this->root);
    }

    protected function tearDown(): void
    {
        $this->filesystem->remove($this->root);
    }

    public function testItFindsTheClassExtendingTheModelThroughAnAlias(): void
    {
        $this->createClass('src/Entity/Order/Order.php', <<<'PHP'
            namespace App\Entity\Order;

            use Sylius\Component\Core\Model\Order as BaseOrder;

            class Order extends BaseOrder
            {
            }
            PHP);
        $this->createClass('src/Entity/Channel/Channel.php', <<<'PHP'
            namespace App\Entity\Channel;

            class Channel extends \Sylius\Component\Core\Model\Channel
            {
            }
            PHP);

        static::assertSame('src/Entity/Order/Order.php', Entity::extending($this->app, 'Sylius\\Component\\Core\\Model\\Order'));
        static::assertSame('src/Entity/Channel/Channel.php', Entity::extending($this->app, 'Sylius\\Component\\Core\\Model\\Channel'));
    }

    public function testItFindsTheEntityWhereverItLives(): void
    {
        $this->createClass('src/Shop/Sales/Model/ShopOrder.php', <<<'PHP'
            namespace App\Shop\Sales\Model;

            use Sylius\Component\Core\Model\Order;

            class ShopOrder extends Order
            {
            }
            PHP);

        static::assertSame('src/Shop/Sales/Model/ShopOrder.php', Entity::extending($this->app, 'Sylius\\Component\\Core\\Model\\Order'));
    }

    public function testItFindsTheMostDerivedConcreteClass(): void
    {
        $this->createClass('src/Model/AbstractOrder.php', <<<'PHP'
            namespace App\Model;

            use Sylius\Component\Core\Model\Order;

            abstract class AbstractOrder extends Order
            {
            }
            PHP);
        $this->createClass('src/Entity/Order/BaseShopOrder.php', <<<'PHP'
            namespace App\Entity\Order;

            use App\Model\AbstractOrder;

            class BaseShopOrder extends AbstractOrder
            {
            }
            PHP);
        $this->createClass('src/Entity/Order/Order.php', <<<'PHP'
            namespace App\Entity\Order;

            class Order extends BaseShopOrder
            {
            }
            PHP);

        static::assertSame('src/Entity/Order/Order.php', Entity::extending($this->app, 'Sylius\\Component\\Core\\Model\\Order'));
    }

    public function testItFailsWithoutAClassExtendingTheModel(): void
    {
        $this->createClass('src/Entity/Order/OrderItem.php', <<<'PHP'
            namespace App\Entity\Order;

            class OrderItem extends \Sylius\Component\Core\Model\OrderItem
            {
            }
            PHP);

        $this->expectExceptionMessage('No class of src/ extends "Sylius\\Component\\Core\\Model\\Order".');

        Entity::extending($this->app, 'Sylius\\Component\\Core\\Model\\Order');
    }

    public function testFindReturnsNullWithoutAClassExtendingTheModel(): void
    {
        static::assertNull(Entity::find($this->app, 'Sylius\\Component\\Core\\Model\\Order'));
    }

    public function testItFailsWhenSeveralClassesExtendTheModel(): void
    {
        $this->createClass('src/Entity/Order/Order.php', <<<'PHP'
            namespace App\Entity\Order;

            class Order extends \Sylius\Component\Core\Model\Order
            {
            }
            PHP);
        $this->createClass('src/Entity/Order/QuoteOrder.php', <<<'PHP'
            namespace App\Entity\Order;

            class QuoteOrder extends \Sylius\Component\Core\Model\Order
            {
            }
            PHP);

        $this->expectExceptionMessage('Several classes of src/ extend "Sylius\\Component\\Core\\Model\\Order": App\\Entity\\Order\\Order, App\\Entity\\Order\\QuoteOrder.');

        Entity::extending($this->app, 'Sylius\\Component\\Core\\Model\\Order');
    }

    private function createClass(string $path, string $code): void
    {
        $this->filesystem->dumpFile($this->root . '/' . $path, "<?php\n\ndeclare(strict_types=1);\n\n" . $code . "\n");
    }
}
