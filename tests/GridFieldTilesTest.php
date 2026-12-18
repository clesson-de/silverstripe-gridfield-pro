<?php

declare(strict_types=1);

namespace Clesson\Silverstripe\Tests\GridFieldPro;

use Clesson\Silverstripe\Forms\GridField\GridFieldTiles;
use SilverStripe\Dev\SapphireTest;

/**
 * Tests the configuration of the tiles component.
 *
 * @package Clesson\GridfieldPro
 * @subpackage Tests
 */
class GridFieldTilesTest extends SapphireTest
{
    /** The component needs no database. */
    protected $usesDatabase = false;

    /**
     * Width, height and gap passed to the constructor reach their own setting.
     */
    public function testConstructorAssignsDimensions(): void
    {
        $tiles = new GridFieldTiles('before', '', 180, 320, 10);

        $this->assertSame(180, $tiles->getTileWidth());
        $this->assertSame(320, $tiles->getTileHeight());
        $this->assertSame(10, $tiles->getTileGap());
    }
}
