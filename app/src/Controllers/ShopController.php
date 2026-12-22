<?php

declare(strict_types=1);

namespace Volta\Controllers;

use Volta\Core\{Database, HttpException, Input, Logger, View};
use Volta\Repositories\{CategoryRepository, ProductRepository};

final class ShopController
{
    private const PER_PAGE = 12;

    public function home(): void
    {
        $categories = CategoryRepository::publicList();
        $shelves = [];
        foreach (array_slice(array_filter($categories, static fn (array $c): bool => (int) $c['product_count'] >= 5), 0, 5) as $category) {
            $shelves[] = ['category' => $category, 'items' => ProductRepository::search(['category_id' => $category['id'], 'sort' => 'moi-cap-nhat'], 1, 5, true)['items']];
        }
        View::render('shop/home', [
            'title' => 'Volta, cửa hàng thiết bị điện tử',
            'categories' => $categories, 'shelves' => $shelves,
            'featured' => ProductRepository::featured(6),
            'latest' => ProductRepository::search(['sort' => 'moi-cap-nhat'], 1, 8, true),
        ]);
    }

    public function index(): void
    {
        $input = new Input($_GET);
        $categories = CategoryRepository::publicList();
        $category = null;
        foreach ($categories as $item) {
            if ($item['slug'] === $input->raw('danh-muc')) {
                $category = $item;
            }
        }
        $query = [
            'q' => mb_substr($input->raw('q'), 0, 100),
            'danh-muc' => $category['slug'] ?? '',
            'gia-tu' => self::price($input->raw('gia-tu')),
            'gia-den' => self::price($input->raw('gia-den')),
            'sap-xep' => array_key_exists($input->raw('sap-xep'), ProductRepository::SORTS) ? $input->raw('sap-xep') : 'moi-cap-nhat',
        ];
        $priceError = $query['gia-tu'] !== '' && $query['gia-den'] !== '' && (int) $query['gia-tu'] > (int) $query['gia-den']
            ? 'Giá từ đang lớn hơn giá đến. Hãy nhập lại khoảng giá.' : null;
        $page = max(1, min(100000, (int) $input->raw('trang')));
        $result = ProductRepository::search([
            'q' => $query['q'],
            'category_id' => $category['id'] ?? null,
            'min' => $priceError ? null : $query['gia-tu'],
            'max' => $priceError ? null : $query['gia-den'],
            'sort' => $query['sap-xep'],
        ], $page, self::PER_PAGE, true);
        View::render('shop/index', [
            'title' => ($category['name'] ?? 'Tất cả sản phẩm') . ' | Volta',
            'categories' => $categories, 'category' => $category, 'query' => $query,
            'result' => $result, 'priceError' => $priceError,
        ]);
    }

    public function show(string $slug): void
    {
        $product = ProductRepository::findPublic($slug);
        if (!$product) {
            throw new HttpException(404, 'Sản phẩm này không tồn tại hoặc đã ngừng hiển thị.');
        }
        View::render('shop/show', ['title' => $product['name'] . ' | Volta', 'product' => $product]);
    }

    public function health(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        $database = 'ok';
        try {
            Database::value('SELECT 1');
        } catch (\Throwable $error) {
            Logger::error($error);
            $database = 'error';
            http_response_code(503);
        }
        echo json_encode(['status' => $database === 'ok' ? 'ok' : 'error', 'database' => $database, 'version' => env('APP_VERSION', 'dev'), 'time' => date('c')]);
    }

    private static function price(string $value): string
    {
        $digits = str_replace(['.', ',', ' '], '', $value);
        return ctype_digit($digits) && strlen($digits) <= 10 ? (string) min((int) $digits, 4_000_000_000) : '';
    }
}
