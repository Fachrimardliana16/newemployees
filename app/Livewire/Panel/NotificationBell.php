<?php

namespace App\Livewire\Panel;

use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.panel')]
#[Title('Notifikasi')]
class NotificationBell extends Component
{
    public bool $open = false;

    public function markAllRead(): void
    {
        Auth::user()->unreadNotifications()->update(['read_at' => now()]);
    }

    public function openNotification(string $id)
    {
        $notification = Auth::user()->notifications()->find($id);

        if (! $notification) {
            return null;
        }

        $notification->markAsRead();

        $url = $notification->data['url'] ?? null;

        if ($url) {
            return redirect($url);
        }

        return null;
    }

    public function render(): View
    {
        $user = Auth::user();

        return view('livewire.panel.notification-bell', [
            'notifications' => $this->open
                ? $user->notifications()->latest()->limit(8)->get()
                : collect(),
            'unreadCount' => $user->unreadNotifications()->count(),
        ]);
    }
}
