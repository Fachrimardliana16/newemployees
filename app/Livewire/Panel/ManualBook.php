<?php

namespace App\Livewire\Panel;

use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.panel')]
#[Title('Buku Panduan')]
class ManualBook extends Component
{
    public function render(): View
    {
        return view('livewire.panel.manual-book');
    }
}
