<?php declare(strict_types=1);
/*
 * Utils unit tests for Utils.php.
 * Copyright (C) 2024 Daniel Kelley
 * (SyncStringTest.php)
 */

 use PHPUnit\Framework\TestCase;
use SampleSyncApp\Utils;

// Load dependencies
require_once __DIR__ . '/../src/Utils.php';

final class SyncStringTest extends TestCase
{
    // Test for the `toSyncString` method.
    public function testToString() : void
    {
        $timezone = new \DateTimeZone('America/New_York');
        // Create a DateTime object for the start date, "2024-03-05 08:00:00 UTC",
        // in the 'America/New_York' timezone
        $todayDt = new DateTime("2024-3-5T8:00:00Z",$timezone);
        // Create a DateTime object for the end date, one day after the start date
        $endDt = (new DateTime("2024-3-5T8:00:00Z",$timezone))
            ->add(new \DateInterval('P1D'));

        // Call the `toSyncString()` method from the `SampleSyncApp\Utils` class
        $testStr = (new Utils())->toSyncString($todayDt, $endDt);
        // Assert that the output string matches the expected string
        $this->assertSame("Synchronizing data between 2024-03-05 and 2024-03-06.",$testStr);
    }
}
