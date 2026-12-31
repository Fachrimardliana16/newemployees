<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Services\EmployeeImportService;
use App\Support\EmployeeFamilyImport;
use App\Support\PanelContext;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeUtilityController extends Controller
{
    public function importTemplate(string $format): StreamedResponse
    {
        abort_unless(in_array($format, ['csv', 'xlsx'], true), 404);
        abort_unless(PanelContext::allows(auth()->user(), 'import_employee_data'), 403);

        return $format === 'csv'
            ? EmployeeImportService::employeeImportTemplateCsv()
            : EmployeeImportService::employeeImportTemplateExcel();
    }

    public function familyTemplate(string $format): StreamedResponse
    {
        abort_unless(in_array($format, ['csv', 'xlsx'], true), 404);
        abort_unless(PanelContext::allows(auth()->user(), 'import_employee_data'), 403);

        return $format === 'csv'
            ? EmployeeFamilyImport::templateCsv()
            : EmployeeFamilyImport::templateExcel();
    }

    public function reportPdf(Request $request): StreamedResponse
    {
        abort_unless(PanelContext::allows(auth()->user(), 'report_employee_data'), 403);

        return EmployeeImportService::generateFilteredPDFReport(
            $request->filled('department') ? (int) $request->query('department') : null,
            $request->filled('position') ? (int) $request->query('position') : null,
            $request->filled('status') ? (int) $request->query('status') : null,
            $request->filled('education') ? (int) $request->query('education') : null,
            $request->filled('grade') ? (int) $request->query('grade') : null,
            in_array($request->query('gender'), ['male', 'female'], true) ? (string) $request->query('gender') : null,
        );
    }
}
