<?php

declare(strict_types=1);

namespace OpenColibri\Starter\Core\Tests\Unit\Util;

use OpenColibri\Starter\Core\App;
use OpenColibri\Starter\Core\Util\AppClass;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

#[CoversClass(AppClass::class)]
final class AppClassTest extends TestCase
{
    private string $root;

    private Filesystem $filesystem;

    private App $app;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/castor-app-class-' . uniqid('', true);
        $this->filesystem = new Filesystem();
        $this->filesystem->mkdir($this->root);
        $this->app = new App('app', $this->root);
    }

    protected function tearDown(): void
    {
        $this->filesystem->remove($this->root);
    }

    public function testItFindsTheClassWhereverItLives(): void
    {
        $this->filesystem->dumpFile($this->root . '/src/Shared/Infrastructure/Sylius/Admin/Menu/RemoveMenuItemsListener.php', '<?php');

        static::assertSame('src/Shared/Infrastructure/Sylius/Admin/Menu/RemoveMenuItemsListener.php', AppClass::find($this->app, 'RemoveMenuItemsListener'));
    }

    public function testItFindsNoClassInAnApplicationWithoutIt(): void
    {
        static::assertNull(AppClass::find($this->app, 'RemoveMenuItemsListener'));

        $this->filesystem->dumpFile($this->root . '/src/Menu/Admin/AdminMenuListener.php', '<?php');

        static::assertNull(AppClass::find($this->app, 'RemoveMenuItemsListener'));
    }

    public function testItFailsWhenSeveralClassesHaveTheName(): void
    {
        $this->filesystem->dumpFile($this->root . '/src/Menu/Admin/RemoveMenuItemsListener.php', '<?php');
        $this->filesystem->dumpFile($this->root . '/src/Admin/Menu/RemoveMenuItemsListener.php', '<?php');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Several classes of src/ are named "RemoveMenuItemsListener"');

        AppClass::find($this->app, 'RemoveMenuItemsListener');
    }

    public function testItFindsTheFilesContainingAText(): void
    {
        $this->filesystem->dumpFile($this->root . '/src/Admin/Menu/ContentMenuListener.php', "<?php ['route' => 'joli_media_sylius_admin_explore'];");
        $this->filesystem->dumpFile($this->root . '/src/Menu/Admin/RemoveMenuItemsListener.php', '<?php');

        static::assertSame(['src/Admin/Menu/ContentMenuListener.php'], AppClass::containing($this->app, "'joli_media_sylius_admin_explore'"));
        static::assertSame([], AppClass::containing($this->app, 'sylius_admin_dashboard'));
    }

    public function testItGivesTheNamespaceOfAFileOfSrc(): void
    {
        static::assertSame('App\\Menu\\Admin', AppClass::namespaceOf('src/Menu/Admin/RemoveMenuItemsListener.php'));
        static::assertSame('App', AppClass::namespaceOf('src/Kernel.php'));
    }

    public function testItRejectsAFileOutsideSrc(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        AppClass::namespaceOf('config/bundles.php');
    }
}
