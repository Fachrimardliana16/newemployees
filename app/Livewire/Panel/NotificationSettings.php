<?php

namespace App\Livewire\Panel;

use App\Services\NotificationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.panel')]
#[Title('Pengaturan Notifikasi')]
class NotificationSettings extends Component
{
    /** @var array<string, bool> */
    public array $settings = [];

    public function mount(): void
    {
        $defaults = array_fill_keys(array_keys(NotificationService::categories()), true);

        $this->settings = array_merge($defaults, Auth::user()->notification_settings ?? []);
    }

    public function save(): void
    {
        $rules = [];

        foreach (array_keys(NotificationService::categories()) as $category) {
            $rules['settings.'.$category] = ['boolean'];
        }

        $this->validate($rules);

        $settings = [];

        foreach (array_keys(NotificationService::categories()) as $category) {
            $settings[$category] = (bool) ($this->settings[$category] ?? true);
        }

        Auth::user()->update(['notification_settings' => $settings]);

        session()->flash('success', 'Pengaturan notifikasi berhasil disimpan.');
    }

    public function render(): View
    {
        return view('livewire.panel.notification-settings', [
            'categories' => NotificationService::categories(),
        ]);
    }
}
