<?php

declare(strict_types=1);

namespace Clesson\Silverstripe\Tests\GridFieldPro;

use Clesson\Silverstripe\Forms\GridField\GridFieldTabLoader;
use SilverStripe\Control\Controller;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\Session;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\GridField\GridField;
use SilverStripe\Forms\GridField\GridFieldConfig_RecordEditor;
use SilverStripe\Forms\GridField\GridFieldDetailForm;
use SilverStripe\Forms\GridField\GridFieldDetailForm_ItemRequest;
use SilverStripe\Forms\GridField\GridFieldLazyLoader;
use SilverStripe\Forms\Tab;
use SilverStripe\Forms\TabSet;

/**
 * Covers delayed rows in hidden tabs and complete lists for every request to the GridField itself.
 *
 * @package Clesson\GridfieldPro
 * @subpackage Tests
 */
class GridFieldTabLoaderTest extends SapphireTest
{
    protected static $extra_dataobjects = [SearchRecord::class];

    protected $usesDatabase = true;

    /** Creates three records and returns their IDs in list order. */
    private function createRecords(): array
    {
        $this->logInWithPermission('ADMIN');
        $ids = [];
        foreach (['A', 'B', 'C'] as $title) {
            $ids[] = SearchRecord::create(['Title' => $title])->write();
        }
        return $ids;
    }

    /** Places the list into a tab of a real form. */
    private function grid(GridFieldLazyLoader $loader): GridField
    {
        $config = GridFieldConfig_RecordEditor::create()->addComponent($loader);
        $grid = GridField::create('Records', '', SearchRecord::get()->sort('ID'), $config);
        $fields = FieldList::create(TabSet::create('Root', Tab::create('Main'), Tab::create('List', $grid)));
        Form::create(Controller::curr(), 'TabLoaderTest', $fields, FieldList::create())->setFormAction('/test');
        return $grid;
    }

    /** Sends a request to the GridField without processing it further. */
    private function address(GridField $grid, array $headers = []): GridField
    {
        $request = new HTTPRequest('GET', 'item/1/edit');
        $request->setSession(new Session([]));
        foreach ($headers as $name => $value) {
            $request->addHeader($name, $value);
        }
        return $grid->setRequest($request);
    }

    /** Opens the middle record the way the GridField does. */
    private function openRecord(GridField $grid, int $id): GridFieldDetailForm_ItemRequest
    {
        $this->address($grid);
        $detail = $grid->getConfig()->getComponentByType(GridFieldDetailForm::class);
        $item = GridFieldDetailForm_ItemRequest::create(
            $grid,
            $detail,
            SearchRecord::get()->byID($id),
            Controller::curr(),
            'DetailForm'
        );
        return $item->setRequest($grid->getRequest());
    }

    /** The surrounding form contains no rows; reloading the GridField delivers them. */
    public function testRowsAreLoadedWithTheTab(): void
    {
        $ids = $this->createRecords();
        $grid = $this->grid(GridFieldTabLoader::create());
        self::assertStringContainsString('grid-field--lazy-loadable', (string) $grid->FieldHolder());
        self::assertCount(0, $grid->getManipulatedList());

        $grid = $this->address($this->grid(GridFieldTabLoader::create()), ['X-Pjax' => 'CurrentField']);
        self::assertStringContainsString('grid-field--lazy-loaded', (string) $grid->FieldHolder());
        self::assertSame($ids, $grid->getManipulatedList()->column('ID'));
    }

    /** Outside of a TabSet nothing would trigger the reload, so the rows are part of the form. */
    public function testRowsAreNotDelayedOutsideOfTabs(): void
    {
        $ids = $this->createRecords();
        $config = GridFieldConfig_RecordEditor::create()->addComponent(GridFieldTabLoader::create());
        $grid = GridField::create('Records', '', SearchRecord::get()->sort('ID'), $config);
        Form::create(Controller::curr(), 'TabLoaderTest', FieldList::create($grid), FieldList::create());
        self::assertSame($ids, $grid->getManipulatedList()->column('ID'));
    }

    /** An opened record still knows its neighbours in the list. */
    public function testOpenedRecordKnowsItsNeighbours(): void
    {
        [$first, $middle, $last] = $this->createRecords();
        $item = $this->openRecord($this->grid(GridFieldTabLoader::create()), $middle);
        self::assertSame($first, $item->getPreviousRecordID());
        self::assertSame($last, $item->getNextRecordID());
    }

    /** Documents the reason for this component; it can be removed once the core behaves like it. */
    public function testCoreComponentLosesTheNeighbours(): void
    {
        $middle = $this->createRecords()[1];
        $item = $this->openRecord($this->grid(GridFieldLazyLoader::create()), $middle);
        self::assertFalse($item->getPreviousRecordID());
        self::assertFalse($item->getNextRecordID());
    }

    /** Lists without write access keep the component. */
    public function testReadonlyListsStayDelayed(): void
    {
        $this->createRecords();
        $grid = $this->grid(GridFieldTabLoader::create())->performReadonlyTransformation();
        self::assertNotNull($grid->getConfig()->getComponentByType(GridFieldTabLoader::class));
    }
}
