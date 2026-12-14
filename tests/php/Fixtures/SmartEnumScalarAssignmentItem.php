<?php

namespace ArchiPro\Silverstripe\SmartEnum\Tests\Fixtures;

use SilverStripe\Dev\TestOnly;
use SilverStripe\ORM\DataObject;

/**
 * SmartEnum columns without {@see \ArchiPro\Silverstripe\SmartEnum\SmartEnumDataExtension}.
 *
 * Property writes and {@see DataObject::update()} therefore store the raw scalar.
 */
class SmartEnumScalarAssignmentItem extends DataObject implements TestOnly
{
    /**
     * @config
     */
    private static string $table_name = 'SmartEnumScalarAssignmentItem';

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
        'VisibilityBracket' => 'SmartEnum('
            . '"ArchiPro\\\\Silverstripe\\\\SmartEnum\\\\Tests\\\\Fixtures\\\\TestPublication", '
            . '"draft", ["use_native_db_enum" => false])',
        'VisibilityNative' => 'SmartEnum('
            . '"ArchiPro\\\\Silverstripe\\\\SmartEnum\\\\Tests\\\\Fixtures\\\\TestPublication", "draft")',
    ];

    /**
     * When set, onBeforeWrite replaces Visibility after earlier validation hooks have run.
     */
    public ?string $assignVisibilityOnBeforeWrite = null;

    protected function onBeforeWrite()
    {
        parent::onBeforeWrite();

        if ($this->assignVisibilityOnBeforeWrite !== null) {
            $this->setField('Visibility', $this->assignVisibilityOnBeforeWrite);
        }
    }
}
