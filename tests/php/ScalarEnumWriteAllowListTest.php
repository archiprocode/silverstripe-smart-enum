<?php

namespace ArchiPro\Silverstripe\SmartEnum\Tests;

use ArchiPro\Silverstripe\SmartEnum\Tests\Fixtures\SmartEnumExtendedScalarItem;
use ArchiPro\Silverstripe\SmartEnum\Tests\Fixtures\SmartEnumScalarAssignmentItem;
use ArchiPro\Silverstripe\SmartEnum\Tests\Fixtures\TestPriority;
use ArchiPro\Silverstripe\SmartEnum\Tests\Fixtures\TestPublication;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\ORM\DB;
use SilverStripe\ORM\DataObject;

/**
 * Out-of-enum scalars must not survive DataObject::write() on varchar or int SmartEnum columns.
 *
 * @internal
 */
class ScalarEnumWriteAllowListTest extends SapphireTest
{
    use ScalarEnumWriteAssertions;

    /**
     * Test classes live under tests/php and are not in the Silverstripe class manifest.
     */
    protected bool $doSetSupportedModuleLocaleToUS = false;

    /**
     * @var array<int, class-string<DataObject>>
     */
    protected static $extra_dataobjects = [
        SmartEnumScalarAssignmentItem::class,
        SmartEnumExtendedScalarItem::class,
    ];

    /**
     * Empty list avoids fixture path resolution (test classes are not in the SS manifest).
     *
     * @var array<int, string>
     */
    protected static $fixture_file = [];

    protected $usesDatabase = true;

    private const OUTSIDE_VISIBILITY = 'public';

    private const OUTSIDE_PRIORITY = 9;

    /**
     * @return array<string, array{0: string, 1: int|string, 2: string}>
     */
    public function scalarAssignmentProvider(): array
    {
        return [
            'string via setField' => ['Visibility', self::OUTSIDE_VISIBILITY, 'setField'],
            'string via property' => ['Visibility', self::OUTSIDE_VISIBILITY, 'property'],
            'string via update' => ['Visibility', self::OUTSIDE_VISIBILITY, 'update'],
            'int via setField' => ['Priority', self::OUTSIDE_PRIORITY, 'setField'],
            'int via property' => ['Priority', self::OUTSIDE_PRIORITY, 'property'],
            'int via update' => ['Priority', self::OUTSIDE_PRIORITY, 'update'],
            'int string via setField' => ['Priority', '9', 'setField'],
        ];
    }

    /**
     * @dataProvider scalarAssignmentProvider
     * @param int|string $outsideValue
     */
    public function testAssignmentDoesNotPersistValueOutsideEnum(
        string $field,
        $outsideValue,
        string $writeApi
    ): void {
        $this->assertColumnIsScalar('SmartEnumScalarAssignmentItem', $field);

        $item = SmartEnumScalarAssignmentItem::create();
        $this->assign($item, $field, $outsideValue, $writeApi);
        $this->writeOrReject($item);

        $this->assertOutsideValueNotStored(SmartEnumScalarAssignmentItem::class, $field, $outsideValue);
    }

    public function testUpdateOfExistingRowDoesNotReplaceEnumWithOutsideValue(): void
    {
        $item = SmartEnumScalarAssignmentItem::create();
        $item->setField('Visibility', TestPublication::Draft->value);
        $item->setField('Priority', TestPriority::Low->value);
        $item->write();

        $item->setField('Visibility', self::OUTSIDE_VISIBILITY);
        $item->setField('Priority', self::OUTSIDE_PRIORITY);
        $this->writeOrReject($item);

        $reloaded = SmartEnumScalarAssignmentItem::get()->byID($item->ID);
        $this->assertNotNull($reloaded);
        $this->assertSame(TestPublication::Draft->value, $reloaded->getField('Visibility'));
        $this->assertEquals(TestPriority::Low->value, $reloaded->getField('Priority'));
        $this->assertOutsideValueNotStored(
            SmartEnumScalarAssignmentItem::class,
            'Visibility',
            self::OUTSIDE_VISIBILITY
        );
        $this->assertOutsideValueNotStored(
            SmartEnumScalarAssignmentItem::class,
            'Priority',
            self::OUTSIDE_PRIORITY
        );
    }

    public function testValueSwappedBeforeSqlIsStillRejected(): void
    {
        $item = SmartEnumScalarAssignmentItem::create();
        $item->setField('Visibility', TestPublication::Draft->value);
        $item->assignVisibilityOnBeforeWrite = self::OUTSIDE_VISIBILITY;
        $this->writeOrReject($item);

        $this->assertOutsideValueNotStored(
            SmartEnumScalarAssignmentItem::class,
            'Visibility',
            self::OUTSIDE_VISIBILITY
        );
        $this->assertSame(
            0,
            SmartEnumScalarAssignmentItem::get()->filter('Visibility', self::OUTSIDE_VISIBILITY)->count()
        );
    }

    public function testReadmeBracketSpecDoesNotPersistValueOutsideEnum(): void
    {
        $item = SmartEnumScalarAssignmentItem::create();
        $item->setField('VisibilityBracket', self::OUTSIDE_VISIBILITY);
        $this->writeOrReject($item);

        $this->assertOutsideValueNotStored(
            SmartEnumScalarAssignmentItem::class,
            'VisibilityBracket',
            self::OUTSIDE_VISIBILITY
        );
    }

    public function testSetFieldOnExtendedModelDoesNotPersistValueOutsideEnum(): void
    {
        $this->assertColumnIsScalar('SmartEnumExtendedScalarItem', 'Visibility');

        $item = SmartEnumExtendedScalarItem::create();
        $item->setField('Visibility', self::OUTSIDE_VISIBILITY);
        $item->setField('Priority', self::OUTSIDE_PRIORITY);
        $this->writeOrReject($item);

        $this->assertOutsideValueNotStored(
            SmartEnumExtendedScalarItem::class,
            'Visibility',
            self::OUTSIDE_VISIBILITY
        );
        $this->assertOutsideValueNotStored(
            SmartEnumExtendedScalarItem::class,
            'Priority',
            self::OUTSIDE_PRIORITY
        );
    }

    public function testExtendedPropertyAndUpdateRejectOutsideValue(): void
    {
        $byProperty = SmartEnumExtendedScalarItem::create();
        $this->assignThenWriteOrReject($byProperty, function () use ($byProperty): void {
            $byProperty->Visibility = self::OUTSIDE_VISIBILITY;
        });

        $byUpdate = SmartEnumExtendedScalarItem::create();
        $this->assignThenWriteOrReject($byUpdate, function () use ($byUpdate): void {
            $byUpdate->update([
                'Visibility' => self::OUTSIDE_VISIBILITY,
                'Priority' => self::OUTSIDE_PRIORITY,
            ]);
        });

        $this->assertOutsideValueNotStored(
            SmartEnumExtendedScalarItem::class,
            'Visibility',
            self::OUTSIDE_VISIBILITY
        );
        $this->assertOutsideValueNotStored(
            SmartEnumExtendedScalarItem::class,
            'Priority',
            self::OUTSIDE_PRIORITY
        );
    }

    public function testSetCastedFieldDoesNotPersistValueOutsideEnum(): void
    {
        $item = SmartEnumScalarAssignmentItem::create();
        $this->assignThenWriteOrReject($item, function () use ($item): void {
            $item->setCastedField('Visibility', self::OUTSIDE_VISIBILITY);
            $item->setCastedField('Priority', self::OUTSIDE_PRIORITY);
        });

        $this->assertOutsideValueNotStored(
            SmartEnumScalarAssignmentItem::class,
            'Visibility',
            self::OUTSIDE_VISIBILITY
        );
        $this->assertOutsideValueNotStored(
            SmartEnumScalarAssignmentItem::class,
            'Priority',
            self::OUTSIDE_PRIORITY
        );
    }

    public function testNativeEnumColumnDoesNotPersistValueOutsideEnum(): void
    {
        $fields = DB::get_schema()->fieldList('SmartEnumScalarAssignmentItem');
        $this->assertStringStartsWith('enum', $fields['VisibilityNative']);

        $item = SmartEnumScalarAssignmentItem::create();
        $item->setField('VisibilityNative', self::OUTSIDE_VISIBILITY);
        $this->writeOrReject($item);

        $this->assertOutsideValueNotStored(
            SmartEnumScalarAssignmentItem::class,
            'VisibilityNative',
            self::OUTSIDE_VISIBILITY
        );
    }

    public function testRowsOutsideKnownVisibilitySetAreNotReadableAsThatValue(): void
    {
        $item = SmartEnumScalarAssignmentItem::create();
        $item->update(['Visibility' => self::OUTSIDE_VISIBILITY]);
        $this->writeOrReject($item);

        $shownAsPublic = SmartEnumScalarAssignmentItem::get()->exclude('Visibility', [
            TestPublication::Draft->value,
            TestPublication::Private->value,
        ]);

        foreach ($shownAsPublic as $row) {
            $this->assertNotSame(self::OUTSIDE_VISIBILITY, $row->getField('Visibility'));
        }
        $this->assertSame(
            0,
            SmartEnumScalarAssignmentItem::get()->filter('Visibility', self::OUTSIDE_VISIBILITY)->count()
        );
    }

    public function testValidBackingValuesStillPersist(): void
    {
        $item = SmartEnumScalarAssignmentItem::create();
        $item->setField('Visibility', TestPublication::Private->value);
        $item->setField('Priority', TestPriority::High->value);
        $item->write();

        $reloaded = SmartEnumScalarAssignmentItem::get()->byID($item->ID);
        $this->assertSame(TestPublication::Private->value, $reloaded->getField('Visibility'));
        $this->assertEquals(TestPriority::High->value, $reloaded->getField('Priority'));
        $this->assertSame(
            1,
            SmartEnumScalarAssignmentItem::get()->filter('Visibility', TestPublication::Private->value)->count()
        );
    }

    public function testLoadingStoredOutsideValueDoesNotThrow(): void
    {
        $item = SmartEnumScalarAssignmentItem::create();
        $item->setField('Visibility', TestPublication::Draft->value);
        $item->setField('Priority', TestPriority::Low->value);
        $item->write();

        DB::prepared_query(
            'UPDATE "SmartEnumScalarAssignmentItem" SET "Visibility" = ?, "Priority" = ? WHERE "ID" = ?',
            [self::OUTSIDE_VISIBILITY, self::OUTSIDE_PRIORITY, $item->ID]
        );
        DataObject::flush_and_destroy_cache();

        $reloaded = SmartEnumScalarAssignmentItem::get()->byID($item->ID);
        $visibility = $reloaded->dbObject('Visibility');
        $priority = $reloaded->dbObject('Priority');

        $this->assertSame(self::OUTSIDE_VISIBILITY, $reloaded->getField('Visibility'));
        $this->assertSame(self::OUTSIDE_VISIBILITY, $visibility->getValue());
        $this->assertEquals(self::OUTSIDE_PRIORITY, $reloaded->getField('Priority'));
        $this->assertEquals(self::OUTSIDE_PRIORITY, $priority->getValue());
        $this->assertSame(
            1,
            SmartEnumScalarAssignmentItem::get()->filter('Visibility', self::OUTSIDE_VISIBILITY)->count()
        );
    }
}
