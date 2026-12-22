<?php

declare(strict_types=1);

namespace Volta\Controllers;

use Volta\Core\{Input, View};
use Volta\Repositories\ActivityRepository;

final class ActivityController
{
    public function index(): void
    {
        $input = new Input($_GET);
        $query = ['q' => mb_substr($input->raw('q'), 0, 100), 'hanh-dong' => $input->raw('hanh-dong'), 'doi-tuong' => $input->raw('doi-tuong')];
        View::render('admin/activity', [
            'title' => 'Nhật ký thao tác', 'query' => $query,
            'result' => ActivityRepository::page(['q' => $query['q'], 'action' => $query['hanh-dong'], 'entity' => $query['doi-tuong']], (int) $input->raw('trang'), 20),
        ], 'admin');
    }
}
