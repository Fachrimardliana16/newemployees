<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

class AppCache
{
    public const EMPLOYEE_STATS_OVERVIEW = 'employee_stats_overview';

    public const EMPLOYEE_STATUS_TAB_COUNTS = 'employee_status_tab_counts';

    public const EMPLOYEE_FILTER_OPTIONS = 'panel:employee_filter_options';

    public const MASTER_BASIC_SALARY_LOOKUP = 'master_basic_salary_lookup';

    public const EMPLOYEE_IMPORT_MASTER_LOOKUPS = 'employee_import_master_lookups';

    public const EMPLOYEE_IMPORT_MKG_BY_ID = 'employee_import_mkg_by_id';

    public const NOTIFICATION_STAFF_RECIPIENTS = 'notification_staff_recipients';

    public const DASHBOARD_CACHE_VERSION = 'dashboard_cache_version';

    public static function dashboardVersion(): int
    {
        return (int) Cache::get(self::DASHBOARD_CACHE_VERSION, 1);
    }

    public static function forgetDashboard(): void
    {
        Cache::forever(self::DASHBOARD_CACHE_VERSION, self::dashboardVersion() + 1);
    }

    public static function forgetEmployeeStats(): void
    {
        Cache::forget(self::EMPLOYEE_STATS_OVERVIEW);
        Cache::forget(self::EMPLOYEE_STATUS_TAB_COUNTS);
        Cache::forget(self::EMPLOYEE_FILTER_OPTIONS);
        self::forgetDashboard();
    }

    public static function forgetSalaryLookup(): void
    {
        Cache::forget(self::MASTER_BASIC_SALARY_LOOKUP);
    }

    public static function forgetImportLookups(): void
    {
        Cache::forget(self::EMPLOYEE_IMPORT_MASTER_LOOKUPS);
        Cache::forget(self::EMPLOYEE_IMPORT_MKG_BY_ID);
    }

    public static function forgetNotificationRecipients(): void
    {
        Cache::forget(self::NOTIFICATION_STAFF_RECIPIENTS);
    }

    /**
     * Flush all shared operational lookup/stat caches without disturbing
     * per-user active import preview or execution payloads.
     */
    public static function forgetAllOperational(): void
    {
        self::forgetEmployeeStats();
        self::forgetSalaryLookup();
        self::forgetImportLookups();
        self::forgetNotificationRecipients();
        self::forgetDashboard();
    }
}
