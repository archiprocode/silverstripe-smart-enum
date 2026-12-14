<?php

namespace ArchiPro\Silverstripe\SmartEnum\Tests\Fixtures;

use SilverStripe\Dev\TestOnly;
use SilverStripe\ORM\DataObject;

/**
 * SmartEnum columns with no per-field storage option.
 *
 * Column type follows DBSmartEnum.default_use_native_db_enum.
 */
class SmartEnumConfigScalarItem extends DataObject implements TestOnly
{
    /**
     * @config
     */
    private static string $table_name = 'SmartEnumConfigScalarItem';

    /**
     * @config
     */
    private static array $db = [
        'Visibility' => 'SmartEnum('
            . '"ArchiPro\\\\Silverstripe\\\\SmartEnum\\\\Tests\\\\Fixtures\\\\TestPublication", "draft")',
        'Priority' => 'SmartEnum('
            . '"ArchiPro\\\\Silverstripe\\\\SmartEnum\\\\Tests\\\\Fixtures\\\\TestPriority", 1)',
    ];
}
