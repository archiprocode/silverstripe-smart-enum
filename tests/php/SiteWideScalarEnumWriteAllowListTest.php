<?php

namespace ArchiPro\Silverstripe\SmartEnum\Tests;

use ArchiPro\Silverstripe\SmartEnum\DBSmartEnum;
use ArchiPro\Silverstripe\SmartEnum\Tests\Fixtures\SmartEnumConfigScalarItem;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\ORM\DataObject;

/**
 * Site-wide default_use_native_db_enum false stores every SmartEnum on a varchar or int column.
 *
 * @internal
 */
class SiteWideScalarEnumWriteAllowListTest extends SapphireTest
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
        SmartEnumConfigScalarItem::class,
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

    public static function setUpBeforeClass(): void
    {
        static::start();
        DBSmartEnum::config()->set('default_use_native_db_enum', false);
        parent::setUpBeforeClass();
    }

    public static function tearDownAfterClass(): void
    {
        parent::tearDownAfterClass();
        DBSmartEnum::config()->remove('default_use_native_db_enum');
    }

    protected function setUp(): void
    {
        DBSmartEnum::config()->set('default_use_native_db_enum', false);
        parent::setUp();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        DBSmartEnum::config()->remove('default_use_native_db_enum');
    }

    /**
     * @return array<string, array{0: string, 1: int|string, 2: string}>
     */
    public function siteWideAssignmentProvider(): array
    {
        return [
            'string via setField' => ['Visibility', self::OUTSIDE_VISIBILITY, 'setField'],
            'string via property' => ['Visibility', self::OUTSIDE_VISIBILITY, 'property'],
            'string via update' => ['Visibility', self::OUTSIDE_VISIBILITY, 'update'],
            'int via setField' => ['Priority', self::OUTSIDE_PRIORITY, 'setField'],
            'int via update' => ['Priority', self::OUTSIDE_PRIORITY, 'update'],
        ];
    }

    /**
     * @dataProvider siteWideAssignmentProvider
     * @param int|string $outsideValue
     */
    public function testSiteWideScalarDefaultDoesNotPersistValueOutsideEnum(
        string $field,
        $outsideValue,
        string $writeApi
    ): void {
        $this->assertColumnIsScalar('SmartEnumConfigScalarItem', $field);

        $item = SmartEnumConfigScalarItem::create();
        $this->assign($item, $field, $outsideValue, $writeApi);
        $this->writeOrReject($item);

        $this->assertOutsideValueNotStored(SmartEnumConfigScalarItem::class, $field, $outsideValue);
    }
}
