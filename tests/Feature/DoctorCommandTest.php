<?php

namespace LaravelAccess\Tests\Feature;

use LaravelAccess\Tests\TestCase;

class DoctorCommandTest extends TestCase
{
    public function test_doctor_command_runs(): void
    {
        $this->artisan('access:doctor')->assertSuccessful();
    }
}
