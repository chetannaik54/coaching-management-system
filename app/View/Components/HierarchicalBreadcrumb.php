<?php

namespace App\View\Components;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use App\Services\HierarchicalNavigationService;

class HierarchicalBreadcrumb extends Component
{
    public $breadcrumbs;
    public $showHome;
    public $homeUrl;

    /**
     * Create a new component instance.
     */
    public function __construct(
        HierarchicalNavigationService $navigationService,
        bool $showHome = true,
        string $homeUrl = '/'
    ) {
        $context = $navigationService->getCurrentContext();
        $this->breadcrumbs = $context['breadcrumbs'] ?? [];
        $this->showHome = $showHome;
        $this->homeUrl = $homeUrl;
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.hierarchical-breadcrumb');
    }
}
