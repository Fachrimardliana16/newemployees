<?php

namespace App\Http\Controllers;

use App\Models\AttendanceMachine;
use App\Models\AttendanceMachineCommand;
use App\Models\AttendanceMachineCommunication;
use App\Models\AttendanceMachineLog;
use App\Models\Employee;
use App\Models\EmployeeAttendanceRecord;
use App\Models\MasterOfficeLocation;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AdmsController extends Controller
{
    private function logCommunication(
        string $sn,
        string $endpoint,
        Request $request,
        string $response,
        int $responseCode = 200,
        ?string $error = null,
        ?AttendanceMachine $machine = null
    ): void {
        try {
            $shouldPersistSuccessLog = $this->shouldPersistSuccessCommunicationLog();

            if ($error || $shouldPersistSuccessLog) {
                AttendanceMachineCommunication::create([
                    'attendance_machine_id' => $machine?->id,
                    'serial_number' => $sn,
                    'endpoint' => $endpoint,
                    'method' => $request->method(),
                    'ip_address' => $request->ip(),
                    'request_params' => json_encode($request->query()),
                    'request_body' => $request->method() === 'POST' ? substr($request->getContent(), 0, 10000) : null,
                    'response_body' => substr($response, 0, 5000),
                    'response_code' => $responseCode,
                    'error_message' => $error,
                ]);
            }

            if ($machine) {
                if ($error) {
                    $machine->increment('communication_error_count');
                    $machine->update([
                        'last_error_at' => now(),
                        'last_error_message' => substr($error, 0, 500),
                    ]);
                } elseif ($shouldPersistSuccessLog) {
                    $machine->increment('communication_success_count');
                }
            }
        } catch (\Exception $e) {
            Log::error('Failed to log communication', ['error' => $e->getMessage()]);
        }
    }

    private function getHandshakeOptions(string $sn, ?AttendanceMachine $machine = null): string
    {
        $errorDelay = $this->normalizeHandshakeInteger(config('services.adms.error_delay', 60), 60);
        $delay = $this->normalizeHandshakeInteger(config('services.adms.delay', 5), 5);
        $transInterval = $this->normalizeHandshakeInteger(config('services.adms.trans_interval', 5), 5);
        $transTimes = (string) config('services.adms.trans_times', '00:00;14:05');

        $options = [
            "GET OPTION FROM: {$sn}",
            'Stamp=9999',
            'OpStamp=9999',
            "ErrorDelay={$errorDelay}",
            "Delay={$delay}",
            "TransTimes={$transTimes}",
            "TransInterval={$transInterval}",
            'TransFlag=TransData AttLog OpLog AttPhoto EnrollUser ChgUser EnrollFP ChgFP FACE UserPic',
        ];

        if ($machine && $machine->auto_sync_time) {
            $timezone = $machine->timezone_offset ?? '7';
            $options[] = "TimeZone={$timezone}";
            $options[] = "GMTPlus={$timezone}";

            Log::info('ADMS TimeZone SENT (auto_sync enabled)', [
                'SN' => $sn,
                'timezone' => $timezone,
            ]);
        } else {
            Log::info('ADMS TimeZone NOT SENT (machine uses own clock)', [
                'SN' => $sn,
                'reason' => $machine ? 'auto_sync_time disabled' : 'machine not in DB',
            ]);
        }

        $options[] = 'Realtime=1';
        $options[] = 'PushVersion=3.0';
        $options[] = 'Encrypt=0';

        return implode("\n", $options);
    }

    private function normalizeHandshakeInteger(mixed $value, int $fallback): int
    {
        $intValue = is_numeric($value) ? (int) $value : $fallback;

        return max(1, min(60, $intValue));
    }

    private function shouldPersistSuccessCommunicationLog(): bool
    {
        return random_int(1, 20) === 1;
    }

    private function withDeadlockRetry(callable $callback, int $maxAttempts = 3)
    {
        $attempt = 1;

        while (true) {
            try {
                return $callback();
            } catch (QueryException $e) {
                $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
                $driverErrorCode = (int) ($e->errorInfo[1] ?? 0);
                $message = strtolower($e->getMessage());

                $isDeadlock = $sqlState === '40001'
                    || $driverErrorCode === 1213
                    || str_contains($message, 'deadlock found')
                    || str_contains($message, 'serialization failure');

                if (! $isDeadlock || $attempt >= $maxAttempts) {
                    throw $e;
                }

                Log::warning('ADMS deadlock detected, retrying DB operation', [
                    'attempt' => $attempt,
                    'max_attempts' => $maxAttempts,
                    'sql_state' => $sqlState,
                    'driver_error_code' => $driverErrorCode,
                    'error' => $e->getMessage(),
                ]);

                usleep(50000 * $attempt);
                $attempt++;
            }
        }
    }

    private function touchMachinePresence(AttendanceMachine $machine, string $ipAddress): void
    {
        $now = now();
        $minimumIntervalSeconds = 30;

        $shouldUpdate = ! $machine->last_heard_at
            || $machine->last_heard_at->diffInSeconds($now) >= $minimumIntervalSeconds
            || $machine->ip_address !== $ipAddress
            || $machine->status !== 'online';

        if ($shouldUpdate) {
            $machine->update([
                'last_heard_at' => $now,
                'ip_address' => $ipAddress,
                'status' => 'online',
            ]);
        }
    }

    private function isAllowedIp(Request $request): bool
    {
        $allowedIps = config('services.adms.allowed_ips', []);

        if (empty($allowedIps)) {
            return true;
        }

        return in_array($request->ip(), $allowedIps, true);
    }

    public function cdata(Request $request)
    {
        if (! $this->isAllowedIp($request)) {
            Log::warning('ADMS rejected request from disallowed IP', [
                'endpoint' => 'cdata',
                'ip' => $request->ip(),
                'SN' => $request->query('SN'),
            ]);

            return response('FORBIDDEN', 403);
        }

        $sn = $request->query('SN');
        $response = '';
        $error = null;

        Log::debug('ADMS cdata Request', [
            'SN' => $sn,
            'IP' => $request->ip(),
            'Method' => $request->method(),
            'Query' => $request->query(),
        ]);

        if (! $sn) {
            $error = 'SN NOT FOUND in request';
            $this->logCommunication($sn ?? 'UNKNOWN', 'cdata', $request, $error, 400, $error);

            return response($error, 400);
        }

        try {
            $machine = AttendanceMachine::where('serial_number', $sn)->first();

            if (! $machine) {
                if (! config('services.adms.allow_auto_register', false)) {
                    Log::warning('ADMS rejected unregistered machine', [
                        'endpoint' => 'cdata',
                        'SN' => $sn,
                        'ip' => $request->ip(),
                    ]);
                    $this->logCommunication($sn, 'cdata', $request, 'UNREGISTERED_DEVICE', 403, 'Unregistered device');

                    return response('UNREGISTERED_DEVICE', 403);
                }

                $locationId = MasterOfficeLocation::first()?->id;

                if ($locationId) {
                    $machine = AttendanceMachine::create([
                        'serial_number' => $sn,
                        'name' => 'Auto Registered: '.$sn,
                        'master_office_location_id' => $locationId,
                        'status' => 'online',
                        'ip_address' => $request->ip(),
                        'last_heard_at' => now(),
                        'auto_sync_time' => false,
                    ]);
                    Log::info('Auto-registered new attendance machine: '.$sn);
                }
            } else {
                $this->touchMachinePresence($machine, $request->ip());
            }

            if ($request->isMethod('post')) {
                $table = $request->query('table');
                $content = $request->getContent();

                if ($table === 'ATTLOG') {
                    Log::info('ADMS ATTLOG Data Received', [
                        'SN' => $sn,
                        'content_length' => strlen($content),
                        'lines' => substr_count($content, "\n"),
                    ]);
                    $this->parseAttendanceLogs($machine, $sn, $content);
                }

                if ($table === 'USER') {
                    Log::info('ADMS USER Data Received', [
                        'SN' => $sn,
                        'content_length' => strlen($content),
                        'sample' => substr($content, 0, 200),
                    ]);
                    $this->parseUserLogs($machine, $sn, $content);
                }

                $response = 'OK';
                $this->logCommunication($sn, 'cdata', $request, $response, 200, null, $machine);

                return response($response);
            }
        } catch (\Exception $e) {
            $error = 'DB Error: '.$e->getMessage();
            Log::error('ADMS cdata DB Error (handshake still sent)', [
                'SN' => $sn,
                'error' => $e->getMessage(),
            ]);
        }

        $response = $this->getHandshakeOptions($sn, $machine ?? null);
        $this->logCommunication($sn, 'cdata', $request, $response, 200, $error, $machine ?? null);

        return response($response);
    }

    public function getrequest(Request $request)
    {
        if (! $this->isAllowedIp($request)) {
            Log::warning('ADMS rejected request from disallowed IP', [
                'endpoint' => 'getrequest',
                'ip' => $request->ip(),
                'SN' => $request->query('SN'),
            ]);

            return response('FORBIDDEN', 403);
        }

        $sn = $request->query('SN');
        $response = '';
        $error = null;

        Log::debug('ADMS getrequest Heartbeat', [
            'SN' => $sn,
            'IP' => $request->ip(),
            'Query' => $request->query(),
        ]);

        if (! $sn) {
            $this->logCommunication($sn ?? 'UNKNOWN', 'getrequest', $request, 'OK', 200, 'No SN provided');

            return response('OK');
        }

        try {
            $machine = AttendanceMachine::where('serial_number', $sn)->first();
            if (! $machine) {
                if (! config('services.adms.allow_auto_register', false)) {
                    Log::warning('ADMS rejected unregistered machine', [
                        'endpoint' => 'getrequest',
                        'SN' => $sn,
                        'ip' => $request->ip(),
                    ]);
                    $this->logCommunication($sn, 'getrequest', $request, 'UNREGISTERED_DEVICE', 403, 'Unregistered device');

                    return response('UNREGISTERED_DEVICE', 403);
                }

                $locationId = MasterOfficeLocation::first()?->id;
                if ($locationId) {
                    $machine = AttendanceMachine::create([
                        'serial_number' => $sn,
                        'name' => 'Auto Registered: '.$sn,
                        'master_office_location_id' => $locationId,
                        'status' => 'online',
                        'ip_address' => $request->ip(),
                        'last_heard_at' => now(),
                        'auto_sync_time' => false,
                    ]);
                }
            } else {
                $this->touchMachinePresence($machine, $request->ip());
            }

            if ($machine) {
                $pendingCommand = AttendanceMachineCommand::where('attendance_machine_id', $machine->id)
                    ->where('status', 'pending')
                    ->orderBy('created_at', 'asc')
                    ->first();

                if ($pendingCommand) {
                    $markedAsSent = $this->withDeadlockRetry(function () use ($pendingCommand) {
                        return AttendanceMachineCommand::whereKey($pendingCommand->id)
                            ->where('status', 'pending')
                            ->update([
                                'status' => 'sent',
                                'sent_at' => now(),
                            ]);
                    });

                    if ($markedAsSent === 0) {
                        $response = 'OK';
                        $this->logCommunication($sn, 'getrequest', $request, $response, 200, null, $machine);

                        return response($response);
                    }

                    $response = "C:{$pendingCommand->id}:{$pendingCommand->command}";

                    Log::info('ADMS Command Sent', [
                        'SN' => $sn,
                        'command_id' => $pendingCommand->id,
                        'command' => $pendingCommand->command,
                    ]);

                    $this->logCommunication($sn, 'getrequest', $request, $response, 200, null, $machine);

                    return response($response);
                }

                // Auto-polling every 10 minutes instead of every 1 minute
                $shouldAskTime = ! $machine->time_checked_at
                    || $machine->time_checked_at->diffInMinutes(now()) >= 10;

                if ($shouldAskTime) {
                    $alreadyAsked = AttendanceMachineCommand::where('attendance_machine_id', $machine->id)
                        ->where('command', 'DATA QUERY INFO')
                        ->whereIn('status', ['pending', 'sent'])
                        ->exists();

                    if (! $alreadyAsked) {
                        AttendanceMachineCommand::create([
                            'attendance_machine_id' => $machine->id,
                            'command' => 'DATA QUERY INFO',
                            'status' => 'pending',
                        ]);
                    }

                    $latestLog = AttendanceMachineLog::where('attendance_machine_id', $machine->id)
                        ->whereNotNull('timestamp')
                        ->where('created_at', '>=', now()->subDay())
                        ->orderByDesc('created_at')
                        ->first();

                    if ($latestLog && $latestLog->timestamp && $latestLog->created_at) {
                        $machineTime = Carbon::parse($latestLog->timestamp);
                        $serverTime = $latestLog->created_at;
                        $driftSeconds = $serverTime->diffInSeconds($machineTime, false);

                        $machine->update([
                            'machine_datetime' => $machineTime,
                            'time_checked_at' => now(),
                            'time_drift_seconds' => $driftSeconds,
                        ]);
                    } else {
                        $machine->update(['time_checked_at' => now()]);
                    }
                }
            }

            $response = 'OK';
            $this->logCommunication($sn, 'getrequest', $request, $response, 200, null, $machine);

            return response($response);
        } catch (\Exception $e) {
            $error = 'DB Error: '.$e->getMessage();
            Log::error('ADMS getrequest DB Error (handshake fallback sent)', [
                'SN' => $sn,
                'error' => $e->getMessage(),
            ]);
            $response = $this->getHandshakeOptions($sn, $machine ?? null);
            $this->logCommunication($sn, 'getrequest', $request, $response, 200, $error, $machine ?? null);

            return response($response);
        }
    }

    public function devicecmd(Request $request)
    {
        if (! $this->isAllowedIp($request)) {
            Log::warning('ADMS rejected request from disallowed IP', [
                'endpoint' => 'devicecmd',
                'ip' => $request->ip(),
                'SN' => $request->query('SN'),
            ]);

            return response('FORBIDDEN', 403);
        }

        $sn = $request->query('SN');
        $id = $request->query('ID');
        $content = $request->getContent();
        $response = 'OK';

        Log::debug('ADMS devicecmd Feedback', [
            'SN' => $sn,
            'ID' => $id,
            'Return' => substr($content, 0, 500),
            'IP' => $request->ip(),
        ]);

        try {
            $machine = AttendanceMachine::where('serial_number', $sn)->first();

            if ($id) {
                $command = AttendanceMachineCommand::find($id);
                if ($command) {
                    $markedCompleted = $this->withDeadlockRetry(function () use ($command, $content) {
                        return AttendanceMachineCommand::whereKey($command->id)
                            ->where('status', '!=', 'completed')
                            ->update([
                                'status' => 'completed',
                                'completed_at' => now(),
                                'response_payload' => $content,
                            ]);
                    });

                    if ($markedCompleted > 0) {
                        Log::info('ADMS Command Completed', [
                            'SN' => $sn,
                            'command_id' => $id,
                            'command' => $command->command,
                            'response_length' => strlen($content),
                        ]);
                    }

                    if (str_contains($command->command, 'INFO')) {
                        $this->parseInfoResponse($sn, $content);
                    }
                }
            }

            if ($sn && str_contains($content, 'DateTime')) {
                $this->parseInfoResponse($sn, $content);
            }

            $this->logCommunication($sn, 'devicecmd', $request, $response, 200, null, $machine);
        } catch (\Exception $e) {
            $error = 'DB Error: '.$e->getMessage();
            Log::error('ADMS devicecmd DB Error', [
                'SN' => $sn,
                'ID' => $id,
                'error' => $e->getMessage(),
            ]);
            $this->logCommunication($sn, 'devicecmd', $request, $response, 200, $error, $machine ?? null);
        }

        return response($response);
    }

    private function parseInfoResponse(string $sn, string $content): void
    {
        $machine = AttendanceMachine::where('serial_number', $sn)->first();
        if (! $machine) {
            return;
        }

        $updateData = [];
        $infoFields = [
            'DeviceName' => '/DeviceName[=:]\s*([^\r\n,]+)/i',
            'FWVersion' => '/FWVersion[=:]\s*([^\r\n,]+)/i',
            'Platform' => '/Platform[=:]\s*([^\r\n,]+)/i',
            'OEMVendor' => '/OEMVendor[=:]\s*([^\r\n,]+)/i',
            'MAC' => '/MAC[=:]\s*([0-9a-fA-F:]+)/i',
            'UserCount' => '/UserCount[=:]\s*(\d+)/i',
            'AttLogCount' => '/AttLogCount[=:]\s*(\d+)/i',
            'FPCount' => '/FPCount[=:]\s*(\d+)/i',
        ];

        $parsedInfo = [];
        foreach ($infoFields as $field => $pattern) {
            if (preg_match($pattern, $content, $matches)) {
                $parsedInfo[$field] = trim($matches[1]);
            }
        }

        if (! empty($parsedInfo['DeviceName'])) {
            $modelParts = [$parsedInfo['DeviceName']];
            if (! empty($parsedInfo['FWVersion'])) {
                $modelParts[] = 'FW:'.$parsedInfo['FWVersion'];
            }
            $deviceModel = implode(' | ', $modelParts);
            if ($machine->device_model !== $deviceModel) {
                $updateData['device_model'] = $deviceModel;
            }
        } elseif (! empty($parsedInfo['Platform'])) {
            $updateData['device_model'] = $parsedInfo['Platform'];
        }

        $machineDateTime = null;
        if (preg_match('/DateTime[=:]\s*(\d{4}-\d{2}-\d{2}[\sT]\d{2}:\d{2}:\d{2})/i', $content, $m)) {
            $machineDateTime = $m[1];
        } elseif (
            preg_match('/\bDate[=:]\s*(\d{4}-\d{2}-\d{2})/i', $content, $dm)
            && preg_match('/\bTime[=:]\s*(\d{2}:\d{2}:\d{2})/i', $content, $tm)
        ) {
            $machineDateTime = $dm[1].' '.$tm[1];
        } elseif (preg_match('/(\d{4}-\d{2}-\d{2}\s+\d{2}:\d{2}:\d{2})/', $content, $m)) {
            $machineDateTime = $m[1];
        }

        if ($machineDateTime) {
            try {
                $serverNow = now()->timezone('Asia/Jakarta');
                $machineTime = Carbon::parse($machineDateTime)->timezone('Asia/Jakarta');
                $driftSeconds = $machineTime->diffInSeconds($serverNow, false) * -1;

                $updateData['machine_datetime'] = $machineTime;
                $updateData['time_checked_at'] = $serverNow;
                $updateData['time_drift_seconds'] = $driftSeconds;
            } catch (\Exception $e) {
                Log::warning('ADMS Failed to parse machine datetime', [
                    'SN' => $sn,
                    'raw_datetime' => $machineDateTime,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        if (! empty($updateData)) {
            $machine->update($updateData);
        }
    }

    private function parseAttendanceLogs($machine, string $sn, string $content): void
    {
        $lines = explode("\n", $content);
        $processedCount = 0;
        $errorCount = 0;
        $batchSize = 200;
        $employeeNameCache = [];
        $attendanceService = new AttendanceService;
        $stateByType = [
            '0' => 'check_in',
            '1' => 'check_out',
            '2' => 'break_out',
            '3' => 'break_in',
            '4' => 'ot_in',
            '5' => 'ot_out',
        ];

        $parsedRows = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $data = explode("\t", $line);
            if (count($data) < 2) {
                continue;
            }

            $pin = trim($data[0]);
            $time = trim($data[1]);
            $type = trim($data[2] ?? '0');
            $verify = trim($data[3] ?? '0');

            if ($pin === '' || $time === '') {
                continue;
            }

            $parsedRows[] = [
                'line' => $line,
                'pin' => $pin,
                'time' => $time,
                'type' => $type,
                'verify' => $verify,
            ];
        }

        foreach (array_chunk($parsedRows, $batchSize) as $batchRows) {
            $missingPins = [];

            foreach ($batchRows as $row) {
                $pin = $row['pin'];
                if (! array_key_exists($pin, $employeeNameCache)) {
                    $missingPins[$pin] = $pin;
                }
            }

            if (! empty($missingPins)) {
                $fetchedNames = Employee::query()
                    ->whereIn('pin', array_values($missingPins))
                    ->pluck('name', 'pin')
                    ->all();

                foreach ($missingPins as $pin) {
                    $employeeNameCache[$pin] = $fetchedNames[$pin] ?? null;
                }
            }

            foreach ($batchRows as $row) {
                $pin = $row['pin'];
                $time = $row['time'];
                $type = $row['type'];
                $verify = $row['verify'];

                try {
                    AttendanceMachineLog::updateOrCreate(
                        [
                            'serial_number' => $sn,
                            'pin' => $pin,
                            'timestamp' => $time,
                        ],
                        [
                            'attendance_machine_id' => $machine?->id,
                            'type' => $type,
                            'raw_payload' => $row['line'],
                        ]
                    );

                    $attendanceTime = Carbon::parse($time);
                    $state = $stateByType[$type] ?? 'check_in';
                    $employeeName = $employeeNameCache[$pin] ?? null;

                    EmployeeAttendanceRecord::updateOrCreate(
                        [
                            'pin' => $pin,
                            'attendance_time' => $attendanceTime->toDateTimeString(),
                            'state' => $state,
                        ],
                        [
                            'employee_name' => $employeeName ?: "Unknown (PIN: {$pin})",
                            'attendance_status' => $attendanceService->calculateAttendanceStatus($state, $attendanceTime),
                            'verification' => $verify,
                            'device' => $machine ? $machine->name : $sn,
                            'office_location_id' => $machine?->master_office_location_id,
                        ]
                    );

                    $processedCount++;
                } catch (\Exception $e) {
                    $errorCount++;
                    Log::error('ADMS Line Parse Error', [
                        'SN' => $sn,
                        'line' => $row['line'],
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        Log::info('ADMS ATTLOG processed', [
            'SN' => $sn,
            'total' => count($lines),
            'processed' => $processedCount,
            'errors' => $errorCount,
        ]);

        if ($machine) {
            $this->detectTimeDriftFromLogs($machine, $content);
        }
    }

    private function parseUserLogs($machine, string $sn, string $content): void
    {
        $lines = explode("\n", $content);
        $syncedCount = 0;

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $data = explode("\t", $line);
            if (count($data) < 2) {
                continue;
            }

            $pin = trim($data[0]);
            $name = trim($data[1]);

            if ($pin === '' || $name === '') {
                continue;
            }

            $employee = Employee::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first();
            if ($employee && empty($employee->pin)) {
                $employee->update(['pin' => $pin]);
                $syncedCount++;
                Log::info('ADMS Synced PIN from machine', [
                    'SN' => $sn,
                    'pin' => $pin,
                    'name' => $name,
                ]);
            }
        }

        Log::info('ADMS USER sync complete', [
            'SN' => $sn,
            'synced' => $syncedCount,
            'total' => count($lines),
        ]);
    }

    private function detectTimeDriftFromLogs(AttendanceMachine $machine, string $content): void
    {
        try {
            $lines = explode("\n", $content);
            $latestTimestamp = null;

            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }

                $data = explode("\t", $line);
                if (count($data) >= 2) {
                    $time = Carbon::parse($data[1]);
                    if (! $latestTimestamp || $time->gt($latestTimestamp)) {
                        $latestTimestamp = $time;
                    }
                }
            }

            if (! $latestTimestamp) {
                return;
            }

            $serverNow = now()->timezone('Asia/Jakarta');
            $absDiffMinutes = abs($serverNow->diffInMinutes($latestTimestamp));

            if ($absDiffMinutes <= 120) {
                $driftSeconds = $latestTimestamp->diffInSeconds($serverNow, false);
                $driftSeconds = -$driftSeconds;

                $machine->update([
                    'machine_datetime' => $latestTimestamp,
                    'time_checked_at' => $serverNow,
                    'time_drift_seconds' => $driftSeconds,
                ]);
            }
        } catch (\Exception $e) {
            Log::warning('ADMS Drift detection failed', [
                'SN' => $machine->serial_number,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
