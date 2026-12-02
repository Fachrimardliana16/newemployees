@props(['status' => 'pending', 'type' => 'permission'])

@php
    if ($type === 'attendance') {
        $label = \App\Support\PanelFormat::attendanceStatus($status);
        $class = \App\Support\PanelFormat::attendanceStatusClass($status);
    } else {
        [$label, $class] = \App\Support\PanelFormat::permissionStatus($status);
    }
@endphp

<span {{ $attributes->merge(['class' => 'panel-badge '.$class]) }}>{{ $label }}</span>
