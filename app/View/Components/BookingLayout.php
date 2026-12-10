<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class BookingLayout extends Component
{
    public function __construct(
        public ?string $title = null,
        public ?string $description = null,
        public string $robots = 'index, follow',
        public ?string $canonical = null,
        public bool $schema = true,
    ) {
        $this->title ??= 'Book a Tour | Amazing Palace Adult Family Home - Auburn, WA';
        $this->description ??= 'Book a free facility tour, care assessment or virtual tour at Amazing Palace Adult Family Home in Auburn, WA. Pick a date and time online in under two minutes.';
        $this->canonical ??= url('/booking');
    }

    /**
     * Get the view / contents that represents the component.
     */
    public function render(): View
    {
        return view('layouts.booking');
    }
}
