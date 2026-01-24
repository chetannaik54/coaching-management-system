<?php

namespace App\View\Components;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use App\Services\HierarchicalNavigationService;
use Illuminate\Support\Facades\Auth;

class BranchBatchSelector extends Component
{
    public $navigationState;
    public $showBatchSelector;
    public $compact;

    /**
     * Create a new component instance.
     */
    public function __construct(
        HierarchicalNavigationService $navigationService,
        bool $showBatchSelector = true,
        bool $compact = false
    ) {
        $this->navigationState = $navigationService->getNavigationState();
        $this->showBatchSelector = $showBatchSelector;
        $this->compact = $compact;
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.branch-batch-selector');
    }
}
