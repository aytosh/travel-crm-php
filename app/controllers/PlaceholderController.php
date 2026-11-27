<?php

class PlaceholderController
{
    public function tickets(): void
    {
        Auth::requireUser();
        view('tickets/index', []);
    }

    public function calendar(): void
    {
        Auth::requireUser();
        view('calendar/index', []);
    }
}
