<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use App\Models\Page;

class ViewServiceProvider extends ServiceProvider
{
    public function boot()
    {
        View::composer('layouts.*', function ($view) {
            $view->with(
                'sidebarPages',
                Page::orderBy('created_at', 'desc')->get()
            );
        });
    }
}
