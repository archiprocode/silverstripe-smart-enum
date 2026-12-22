<?php

/**
 * Opt-in bootstrap: enable backed enum FQCNs in DataObject `$db` arrays.
 *
 * Copy this code into your application's `_config.php` (usually `app/_config.php`). Silverstripe does not load PHP
 * files from the `_config/` directory.
 */

use ArchiPro\Silverstripe\SmartEnum\SmartEnumServiceConfigurationLocator;

// Preferred: idempotent, safe if bootstrap runs more than once.
SmartEnumServiceConfigurationLocator::install();

// Equivalent explicit form:
// use SilverStripe\Core\Injector\Injector;
// $injector = Injector::inst();
// $injector->setConfigLocator(new SmartEnumServiceConfigurationLocator($injector->getConfigLocator()));
