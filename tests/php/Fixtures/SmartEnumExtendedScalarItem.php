<?php

namespace ArchiPro\Silverstripe\SmartEnum\Tests\Fixtures;

use ArchiPro\Silverstripe\SmartEnum\SmartEnumDataExtension;
use SilverStripe\Dev\TestOnly;
use SilverStripe\ORM\DataObject;

/**
 * Scalar SmartEnum column with the optional typed-accessor extension applied.
 *
 * The extension guards property writes. {@see DataObject::setField()} does not call it.
 */
class SmartEnumExtendedScalarItem extends DataObject implements TestOnly
{
    /**
     * @config
     */
    private static string $table_name = 'SmartEnumExtendedScalarItem';

    /**
     * @config
     */
    private static array $extensions = [
        SmartEnumDataExtension::class,
    ];

    /**
     * @config
     */
    private static array $db = [
        'Visibility' => 'SmartEnum('
            . '"ArchiPro\\\\Silverstripe\\\\SmartEnum\\\\Tests\\\\Fixtures\\\\TestPublication", '
            . '"draft", array("use_native_db_enum" => false))',
        'Priority' => 'SmartEnum('
            . '"ArchiPro\\\\Silverstripe\\\\SmartEnum\\\\Tests\\\\Fixtures\\\\TestPriority", '
            . '1, array("use_native_db_enum" => false))',
    ];
}
