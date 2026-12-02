<?php

namespace App\Console\Commands;

use App\Models\Employee;
use App\Models\User;
use App\Support\UserDeletionGuard;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Telescope\Telescope;

class RepairEmployeeDuplicates extends Command
{
    protected $signature = 'simpeg:repair-employee-duplicates
        {--apply : Apply the repair instead of only reporting it}
        {--delete-orphan-users : Also delete unused placeholder import users}';

    protected $description = 'Repair duplicate employee rows and reconnect real user accounts to the complete employee record.';

    public function handle(): int
    {
        $employees = Employee::query()->orderBy('id')->get();
        $users = User::query()->get()->keyBy('id');
        $minimalByName = $employees->whereNull('nippam')->groupBy(fn (Employee $employee): string => $this->nameKey($employee->name));
        $fullByName = $employees->whereNotNull('nippam')->groupBy(fn (Employee $employee): string => $this->nameKey($employee->name));

        $repoints = [];
        $duplicateDeletes = [];
        $ambiguous = [];
        $usersByUsername = $users->whereNotNull('username')->groupBy('username');
        $employeesByUsername = $employees->whereNotNull('username')->groupBy('username');

        // Employee rows updated by an import used to be assigned to the
        // importing admin. Reconnect them to the account with the same
        // username when the account name also matches.
        foreach ($employees as $employee) {
            $username = trim((string) $employee->username);

            if ($username === '') {
                continue;
            }

            $usernameUsers = $usersByUsername->get($username, collect());
            $usernameEmployees = $employeesByUsername->get($username, collect());

            if ($usernameUsers->count() !== 1 || $usernameEmployees->count() !== 1) {
                continue;
            }

            $user = $usernameUsers->first();

            if ($this->nameKey($user->name) === $this->nameKey($employee->name) && (int) $employee->users_id !== (int) $user->id) {
                $repoints[$employee->id] = ['employee_id' => $employee->id, 'from_user' => $employee->users_id, 'to_user' => $user->id, 'name' => $employee->name];
            }
        }

        foreach ($fullByName as $key => $fullRows) {
            $minimalRows = $minimalByName->get($key, collect());
            $realUsers = $minimalRows
                ->map(fn (Employee $employee) => $users->get($employee->users_id))
                ->filter(fn (?User $user) => $user !== null && ! $this->isPlaceholderUser($user))
                ->unique('id')
                ->values();

            if ($realUsers->count() > 1) {
                $ambiguous[] = "{$fullRows->first()->name}: beberapa akun pengguna nyata pada baris duplikat";

                continue;
            }

            if ($realUsers->count() !== 1) {
                continue;
            }

            $realUserId = (int) $realUsers->first()->id;

            foreach ($fullRows as $fullRow) {
                $currentUser = $users->get($fullRow->users_id);

                if ($fullRow->users_id !== $realUserId && ($currentUser === null || $this->isPlaceholderUser($currentUser))) {
                    $repoints[$fullRow->id] = ['employee_id' => $fullRow->id, 'from_user' => $fullRow->users_id, 'to_user' => $realUserId, 'name' => $fullRow->name];
                }
            }

            if ($minimalRows->count() === 1 && $fullRows->count() === 1) {
                $minimal = $minimalRows->first();

                if (! $this->employeeHasRelatedData($minimal->id)) {
                    $duplicateDeletes[] = ['employee_id' => $minimal->id, 'name' => $minimal->name, 'canonical_id' => $fullRows->first()->id];
                } else {
                    $ambiguous[] = "{$minimal->name}: baris duplikat masih memiliki data terkait dan tidak dihapus";
                }
            }
        }

        $repoints = array_values($repoints);

        $this->table(['Tindakan', 'Jumlah'], [
            ['Pemetaan pengguna diperbaiki', count($repoints)],
            ['Baris duplikat tanpa data dihapus', count($duplicateDeletes)],
            ['Perlu peninjauan manual', count($ambiguous)],
        ]);

        if ($repoints !== []) {
            $this->line('Pemetaan pengguna:');
            $this->table(['Pegawai', 'Employee ID', 'Dari user', 'Ke user'], array_map(
                fn (array $row): array => [$row['name'], $row['employee_id'], $row['from_user'], $row['to_user']],
                $repoints,
            ));
        }

        if ($duplicateDeletes !== []) {
            $this->line('Duplikat tanpa data terkait:');
            $this->table(['Pegawai', 'Employee ID', 'Data lengkap'], array_map(
                fn (array $row): array => [$row['name'], $row['employee_id'], $row['canonical_id']],
                $duplicateDeletes,
            ));
        }

        if ($ambiguous !== []) {
            $this->warn('Perlu peninjauan manual:');

            foreach ($ambiguous as $line) {
                $this->line(' - '.$line);
            }
        }

        if (! $this->option('apply')) {
            $this->info('Mode pemeriksaan. Jalankan dengan --apply untuk menerapkan perbaikan.');

            return self::SUCCESS;
        }

        $deletedUsers = 0;

        $apply = function () use ($repoints, $duplicateDeletes, &$deletedUsers): void {
            DB::transaction(function () use ($repoints, $duplicateDeletes, &$deletedUsers): void {
                foreach ($repoints as $row) {
                    Employee::withTrashed()->whereKey($row['employee_id'])->update(['users_id' => $row['to_user']]);
                }

                foreach ($duplicateDeletes as $row) {
                    Employee::query()->whereKey($row['employee_id'])->delete();
                }

                if ($this->option('delete-orphan-users')) {
                    $placeholderUsers = User::query()
                        ->where('email', 'like', 'pegawai_%@pdam.com')
                        ->whereDoesntHave('roles')
                        ->whereNotIn('id', Employee::withTrashed()->select('users_id'))
                        ->get();

                    foreach ($placeholderUsers as $user) {
                        if (UserDeletionGuard::deletionBlockedReason($user) === null) {
                            $user->deleteQuietly();
                            $deletedUsers++;
                        }
                    }
                }
            });
        };

        if (class_exists(Telescope::class)) {
            Telescope::withoutRecording($apply);
        } else {
            $apply();
        }

        $this->info('Perbaikan diterapkan: '.count($repoints).' pemetaan, '.count($duplicateDeletes).' duplikat, '.$deletedUsers.' user placeholder.');

        return self::SUCCESS;
    }

    private function nameKey(?string $name): string
    {
        return Str::upper(Str::squish((string) $name));
    }

    private function isPlaceholderUser(User $user): bool
    {
        return str_ends_with(strtolower((string) $user->email), '@pdam.com')
            && str_starts_with(strtolower((string) $user->email), 'pegawai_');
    }

    private function employeeHasRelatedData(int $employeeId): bool
    {
        foreach (Schema::getTableListing() as $table) {
            if ($table === 'employees') {
                continue;
            }

            $columns = collect(Schema::getColumns($table))->pluck('name');

            foreach (['employee_id', 'employees_id'] as $column) {
                if ($columns->contains($column) && DB::table($table)->where($column, $employeeId)->exists()) {
                    return true;
                }
            }
        }

        return false;
    }
}
