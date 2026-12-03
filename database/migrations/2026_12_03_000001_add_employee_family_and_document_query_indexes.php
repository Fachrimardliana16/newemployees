<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_families', function (Blueprint $table): void {
            $table->index('employees_id', 'emp_fam_employee_idx');
            $table->index('family_name', 'emp_fam_name_idx');
            $table->index('family_gender', 'emp_fam_gender_idx');
            $table->index('is_emergency_contact', 'emp_fam_emergency_idx');
        });

        Schema::table('employee_documents', function (Blueprint $table): void {
            $table->index('employee_id', 'emp_doc_employee_idx');
            $table->index('document_type', 'emp_doc_type_idx');
            $table->index('uploaded_by', 'emp_doc_uploaded_idx');
            $table->index('issue_date', 'emp_doc_issue_idx');
            $table->index('expiry_date', 'emp_doc_expiry_idx');
            $table->index('created_at', 'emp_doc_created_idx');
        });
    }

    public function down(): void
    {
        Schema::table('employee_families', function (Blueprint $table): void {
            $table->dropIndex('emp_fam_employee_idx');
            $table->dropIndex('emp_fam_name_idx');
            $table->dropIndex('emp_fam_gender_idx');
            $table->dropIndex('emp_fam_emergency_idx');
        });

        Schema::table('employee_documents', function (Blueprint $table): void {
            $table->dropIndex('emp_doc_employee_idx');
            $table->dropIndex('emp_doc_type_idx');
            $table->dropIndex('emp_doc_uploaded_idx');
            $table->dropIndex('emp_doc_issue_idx');
            $table->dropIndex('emp_doc_expiry_idx');
            $table->dropIndex('emp_doc_created_idx');
        });
    }
};
