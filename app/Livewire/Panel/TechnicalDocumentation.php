<?php

namespace App\Livewire\Panel;

use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.panel')]
#[Title('Dokumentasi Teknis')]
class TechnicalDocumentation extends Component
{
    public function render(): View
    {
        return view('livewire.panel.technical-documentation');
    }
}
