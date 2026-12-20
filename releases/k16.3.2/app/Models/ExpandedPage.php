<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExpandedPage extends Model
{
    protected static function booted(): void
    {
        static::saving(function (ExpandedPage $page) {
            $page->notice_category = $page->page_type === 'notice'
                ? ($page->notice_category ?? 'other')
                : null;
        });
    }

    //    
    protected $table = 'expanded_pages';
    protected $guarded = ['id',]; 
}
