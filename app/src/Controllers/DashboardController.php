<?php

declare(strict_types=1);

namespace Volta\Controllers;

use Volta\Core\{Auth, View};
use Volta\Repositories\{ActivityRepository, CategoryRepository, ProductRepository, UserRepository};
use Volta\Services\SystemInfo;

final class DashboardController
{
    public function index(): void
    {
        if (!Auth::isAdmin()) {
            View::redirect('/quan-tri/san-pham');
        }
        View::render('admin/dashboard', [
            'title' => 'Tổng quan',
            'products' => ProductRepository::statistics(),
            'lowStock' => ProductRepository::lowStock(8),
            'categories' => CategoryRepository::all(),
            'users' => UserRepository::statistics(),
            'system' => SystemInfo::collect(),
            'activities' => ActivityRepository::latest(8),
        ], 'admin');
    }
}
