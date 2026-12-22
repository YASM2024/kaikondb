<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;
use App\Models\ExpandedPage;

class SiteFooter extends Component
{
    /**
     * @var \Illuminate\Support\Collection<int, \App\Models\ExpandedPage>
     */
    public $expandedPages;

    public function __construct()
    {
        $this->expandedPages = ExpandedPage::whereIn('page_type', ['expanded_page', 'both'])->where('open', 1)->orderBy('seq', 'asc')->get()
            ->push((object) [
                'route_name' => 'developer',
                'title' => '開発・ヘルプ',
                'title_en' => 'Development & Help',
            ]);
    }

    public function render(): View
    {
        return view('kaikon::components.site-footer-view');
    }
}
