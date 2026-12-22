<?php

namespace ArchiPro\Silverstripe\SmartEnum\Tests;

use ArchiPro\Silverstripe\SmartEnum\Tests\Fixtures\IntEnumItem;
use ArchiPro\Silverstripe\SmartEnum\Tests\Fixtures\IntEnumItemTyped;
use ArchiPro\Silverstripe\SmartEnum\Tests\Fixtures\TestLevel;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\DB;

/**
 * What int-backed enums store on ENUM and INT columns: zero, "no value" and invalid input.
 *
 * @internal
 */
class IntEnumStorageTest extends SapphireTest
{
    private const FORM = 'form';

    private const TYPED = 'typed accessor';

    private const DIRECT = 'direct assignment';

    /**
     * Test classes live under tests/php and are not in the Silverstripe class manifest.
     */
    protected bool $doSetSupportedModuleLocaleToUS = false;

    /**
     * @var array<int, class-string<DataObject>>
     */
    protected static $extra_dataobjects = [
        IntEnumItem::class,
        IntEnumItemTyped::class,
    ];

    /**
     * @var array<int, string>
     */
    protected static $fixture_file = [];

    protected $usesDatabase = true;

    /**
     * Every column with every way of setting it. The values are looped over inside each test, because SapphireTest
     * resets the database between data sets.
     *
     * @return iterable<string, array{0: string, 1: string}>
     */
    public function fieldAndRouteProvider(): iterable
    {
        foreach (array_keys(IntEnumItem::FIELDS) as $field) {
            foreach ([IntEnumStorageTest::FORM, IntEnumStorageTest::TYPED, IntEnumStorageTest::DIRECT] as $route) {
                yield "$field, $route" => [$field, $route];
            }
        }
    }

    /**
     * @dataProvider fieldAndRouteProvider
     */
    public function testValueIsStoredOnCreate(string $field, string $route): void
    {
        foreach ($this->acceptedValues($field, $route) as $label => [$value, $stored]) {
            $item = $this->newItem($route);
            $this->assign($item, $field, $route, $value);
            $item->write();

            $this->assertStored($stored, $item, $field, $label);
        }
    }

    /**
     * @dataProvider fieldAndRouteProvider
     */
    public function testValueIsStoredOnUpdate(string $field, string $route): void
    {
        foreach ($this->acceptedValues($field, $route) as $label => [$value, $stored]) {
            $item = $this->existingItem($route, $field);
            $this->assign($item, $field, $route, $value);
            $item->write();

            $this->assertStored($stored, $item, $field, $label);
        }
    }

    /**
     * PHP treats 0 and null as loosely equal, so a change between them could be missed.
     *
     * @dataProvider levelColumnProvider
     */
    public function testChangeBetweenZeroAndNoValueIsStored(string $field): void
    {
        foreach ([IntEnumStorageTest::FORM, IntEnumStorageTest::TYPED, IntEnumStorageTest::DIRECT] as $route) {
            $item = $this->existingItem($route, $field);

            foreach ([0, null, '0', '', 0] as $value) {
                $this->assign($item, $field, $route, $value);
                $item->write();
                $this->assertStored(is_numeric($value) ? 0 : null, $item, $field, $route);

                $item = DataObject::get($item::class)->byID($item->ID);
            }
        }
    }

    /**
     * @dataProvider fieldAndRouteProvider
     */
    public function testNonIntegerIsRejected(string $field, string $route): void
    {
        $values = [
            'text' => 'abc',
            'number then text' => '2junk',
            'decimal string' => '1.0',
            'zero-padded string' => '03',
            'space-padded string' => ' 3',
            'signed string' => '+3',
            'string beyond the integer range' => '99999999999999999999',
            'float' => 3.0,
            'false' => false,
        ];

        foreach ($values as $label => $value) {
            $item = $this->existingItem($route, $field);

            $rejectedOn = 'assignment';
            try {
                $this->assign($item, $field, $route, $value);
                $rejectedOn = 'save';
                $item->write();
                $rejectedOn = 'never';
            } catch (\InvalidArgumentException $exception) {
                $this->assertStringContainsString('DBSmartEnum', $exception->getMessage(), $label);
            }

            $this->assertSame($route === IntEnumStorageTest::DIRECT ? 'save' : 'assignment', $rejectedOn, $label);
            $this->assertStored(1, $item, $field, $label);
        }
    }

    /**
     * @return array<string, array{0: string, 1: int|null}>
     */
    public function unsetFieldProvider(): array
    {
        return [
            'ENUM without a default' => ['LevelEnum', null],
            'INT without a default' => ['LevelInt', null],
            'ENUM with a default' => ['LevelWithDefaultEnum', 1],
            'INT with a default' => ['LevelWithDefaultInt', 1],
            'ENUM with a default of 0' => ['LevelWithZeroDefaultEnum', 0],
            'INT with a default of 0' => ['LevelWithZeroDefaultInt', 0],
        ];
    }

    /**
     * @dataProvider unsetFieldProvider
     */
    public function testUnsetFieldStoresItsDefault(string $field, ?int $stored): void
    {
        $item = IntEnumItem::create();
        $item->write();

        $this->assertStored($stored, $item, $field);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public function levelColumnProvider(): array
    {
        return [
            'ENUM column' => ['LevelEnum'],
            'INT column' => ['LevelInt'],
        ];
    }

    /**
     * @dataProvider levelColumnProvider
     */
    public function testStoredZeroSurvivesARewrite(string $field): void
    {
        $item = IntEnumItem::create();
        $item->write();
        DB::query(sprintf('UPDATE "IntEnumItem" SET "%s" = \'0\' WHERE "ID" = %d', $field, $item->ID));

        $reloaded = IntEnumItem::get()->byID($item->ID);
        $reloaded->forceChange();
        $reloaded->write();

        $this->assertStored(0, $reloaded, $field);
    }

    /**
     * @dataProvider levelColumnProvider
     */
    public function testZeroCaseIsReadBackAsTheCase(string $field): void
    {
        $item = IntEnumItemTyped::create();
        $item->$field = TestLevel::None;
        $item->write();

        $this->assertSame(TestLevel::None, IntEnumItemTyped::get()->byID($item->ID)->$field);
    }

    /**
     * @dataProvider levelColumnProvider
     */
    public function testEnumCaseNeedsTheTypedAccessor(string $field): void
    {
        $item = IntEnumItem::create();

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('not a DBField');

        $item->$field = TestLevel::High;
    }

    /**
     * @dataProvider levelColumnProvider
     */
    public function testIntegerOutsideTheEnumIsRejectedByTheField(string $field): void
    {
        foreach ([IntEnumStorageTest::FORM, IntEnumStorageTest::TYPED] as $route) {
            try {
                $this->assign($this->newItem($route), $field, $route, 99);
                $this->fail("The value was accepted by the $route route.");
            } catch (\InvalidArgumentException $exception) {
                $this->assertStringContainsString('does not match any case', $exception->getMessage());
            }
        }
    }

    /**
     * Known limitation: direct assignment is only checked for being an integer, not for being on the enum.
     */
    public function testIntegerOutsideTheEnumIsNotRejectedOnDirectAssignment(): void
    {
        $item = IntEnumItem::create();
        $item->LevelEnum = 99;
        $item->LevelInt = 99;
        $item->write();

        $this->assertSame('', $this->rawValue($item, 'LevelEnum'));
        $this->assertSame(99, (int) $this->rawValue($item, 'LevelInt'));
    }

    /**
     * Values the field accepts, each with what the column should then hold.
     *
     * @return array<string, array{0: mixed, 1: int|null}>
     */
    private function acceptedValues(string $field, string $route): array
    {
        $values = [
            'another case' => [3, 3],
            'another case as a string' => ['3', 3],
            'null' => [null, null],
            'blank' => ['', null],
        ];

        if (str_starts_with($field, 'Level')) {
            $values['zero'] = [0, 0];
            $values['zero as a string'] = ['0', 0];

            if ($route === IntEnumStorageTest::TYPED) {
                $values['zero case'] = [TestLevel::None, 0];
                $values['another enum case'] = [TestLevel::High, 3];
            }
        }

        return $values;
    }

    private function newItem(string $route): DataObject
    {
        return $route === IntEnumStorageTest::TYPED ? IntEnumItemTyped::create() : IntEnumItem::create();
    }

    /**
     * A saved record whose field holds 1, as it comes back from the database.
     */
    private function existingItem(string $route, string $field): DataObject
    {
        $item = $this->newItem($route);
        $item->$field = 1;
        $item->write();

        return DataObject::get($item::class)->byID($item->ID);
    }

    private function assign(DataObject $item, string $field, string $route, mixed $value): void
    {
        if ($route === IntEnumStorageTest::FORM) {
            // FormField::saveInto() sets submitted values this way.
            $item->setCastedField($field, $value);
            return;
        }

        $item->$field = $value;
    }

    /**
     * Checks the column type as well as the value, so that a test cannot pass on the wrong kind of column.
     */
    private function assertStored(?int $expected, DataObject $item, string $field, string $message = ''): void
    {
        $columnType = DB::get_schema()->fieldList($item->baseTable())[$field];
        $this->assertStringStartsWith(str_ends_with($field, 'Int') ? 'int' : 'enum(', $columnType);

        $stored = $this->rawValue($item, $field);
        $this->assertSame(
            $expected === null ? null : (string) $expected,
            $stored === null ? null : (string) $stored,
            $message
        );
    }

    /**
     * The column's value as the database returns it, without the field's own coercion.
     */
    private function rawValue(DataObject $item, string $field): int|string|null
    {
        return DB::query(sprintf('SELECT "%s" FROM "%s" WHERE "ID" = %d', $field, $item->baseTable(), $item->ID))
            ->value();
    }
}
