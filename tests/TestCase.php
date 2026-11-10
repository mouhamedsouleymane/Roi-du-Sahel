<?php

namespace Tests;

use App\Models\AcademicYear;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Reset the static AcademicYear cache between tests to prevent
        // stale in-memory state leaking across RefreshDatabase resets.
        AcademicYear::resetCache();
    }
}
