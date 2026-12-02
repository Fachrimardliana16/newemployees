<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\MasterOfficeLocation;
use App\Services\AttendanceService;
use Tests\TestCase;

class AttendanceGpsTest extends TestCase
{
    private function employee(): ?Employee
    {
        return Employee::query()->first();
    }

    public function test_impossible_accuracy_is_rejected_as_suspected_fake(): void
    {
        $employee = $this->employee();

        if (! $employee) {
            $this->markTestSkipped('Seeded employee is not available.');
        }

        $result = (new AttendanceService)->validateGps($employee, -6.2, 106.8, 0.1, 0.0);

        $this->assertFalse($result['valid']);
        $this->assertTrue($result['suspected_fake']);
    }

    public function test_zero_coordinates_are_rejected(): void
    {
        $employee = $this->employee();

        if (! $employee) {
            $this->markTestSkipped('Seeded employee is not available.');
        }

        $result = (new AttendanceService)->validateGps($employee, 0.0, 0.0, 10.0, 5.0);

        $this->assertFalse($result['valid']);
        $this->assertTrue($result['suspected_fake']);
    }

    public function test_stale_location_timestamp_is_rejected(): void
    {
        $employee = $this->employee();

        if (! $employee) {
            $this->markTestSkipped('Seeded employee is not available.');
        }

        $result = (new AttendanceService)->validateGps(
            $employee,
            -6.2,
            106.8,
            10.0,
            5.0,
            gpsTimestamp: now()->subMinutes(10)->timestamp,
        );

        $this->assertFalse($result['valid']);
        $this->assertStringContainsString('kedaluwarsa', (string) $result['reason']);
    }

    public function test_future_location_timestamp_is_rejected(): void
    {
        $employee = $this->employee();

        if (! $employee) {
            $this->markTestSkipped('Seeded employee is not available.');
        }

        $result = (new AttendanceService)->validateGps(
            $employee,
            -6.2,
            106.8,
            10.0,
            5.0,
            gpsTimestamp: now()->addMinutes(10)->timestamp,
        );

        $this->assertFalse($result['valid']);
        $this->assertTrue($result['suspected_fake']);
    }

    public function test_static_gps_with_good_accuracy_is_flagged(): void
    {
        $employee = $this->employee();
        $location = MasterOfficeLocation::query()->whereNotNull('latitude')->whereNotNull('longitude')->first();

        if (! $employee || ! $location) {
            $this->markTestSkipped('Seeded employee or office location is not available.');
        }

        $result = (new AttendanceService)->validateGps(
            $employee,
            (float) $location->latitude,
            (float) $location->longitude,
            8.0,
            0.1,
            $location->id,
        );

        $this->assertTrue($result['suspected_fake']);
        $this->assertStringContainsString('Statis', (string) $result['reason']);
    }
}
