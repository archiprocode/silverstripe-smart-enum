<?php

namespace ArchiPro\Silverstripe\SmartEnum\Tests\Fixtures;

use SilverStripe\Dev\TestOnly;
use SilverStripe\ORM\DataObject;

/**
 * Int-backed enums on ENUM and INT columns, without the typed accessors.
 */
class IntEnumItem extends DataObject implements TestOnly
{
    /**
     * `Level` has a zero case and `Priority` does not. The suffix names the column type.
     *
     * The option is written as `array(...)` because the schema build cuts a field spec at its first `[`.
     */
    public const FIELDS = [
        'LevelEnum' => 'SmartEnum("' . IntEnumItem::LEVEL . '")',
        'LevelInt' => 'SmartEnum("' . IntEnumItem::LEVEL . '", null, array("use_native_db_enum" => false))',
        'LevelWithDefaultEnum' => 'SmartEnum("' . IntEnumItem::LEVEL . '", 1)',
        'LevelWithDefaultInt' => 'SmartEnum("' . IntEnumItem::LEVEL . '", 1, array("use_native_db_enum" => false))',
        'LevelWithZeroDefaultEnum' => 'SmartEnum("' . IntEnumItem::LEVEL . '", 0)',
        'LevelWithZeroDefaultInt' => 'SmartEnum("' . IntEnumItem::LEVEL . '", 0, array("use_native_db_enum" => false))',
        'PriorityEnum' => 'SmartEnum("' . IntEnumItem::PRIORITY . '")',
        'PriorityInt' => 'SmartEnum("' . IntEnumItem::PRIORITY . '", null, array("use_native_db_enum" => false))',
    ];

    private const LEVEL = 'ArchiPro\\\\Silverstripe\\\\SmartEnum\\\\Tests\\\\Fixtures\\\\TestLevel';

    private const PRIORITY = 'ArchiPro\\\\Silverstripe\\\\SmartEnum\\\\Tests\\\\Fixtures\\\\TestPriority';

    /**
     * @config
     */
    private static string $table_name = 'IntEnumItem';

    /**
     * @config
     */
    private static array $db = IntEnumItem::FIELDS;
}
