<?php

declare(strict_types=1);

namespace Volta\Controllers;

use RuntimeException;
use Volta\Core\{Cache, HttpException, Input, Session, View};
use Volta\Repositories\{ActivityRepository, CategoryRepository, ProductRepository};
use Volta\Services\ImageService;

final class ProductController
{
    private const PER_PAGE = 15;
    private const BLANK = ['id' => 0, 'sku' => '', 'name' => '', 'category_id' => 0, 'description' => '', 'price' => '', 'stock' => '', 'low_stock_threshold' => 10, 'status' => 'active', 'specs' => '', 'is_featured' => 0];

    public function index(): void
    {
        $query = self::listQuery();
        View::render('admin/products', [
            'title' => 'Sản phẩm', 'query' => $query,
            'categories' => CategoryRepository::all(),
            'result' => ProductRepository::search(self::filters($query), (int) (new Input($_GET))->raw('trang'), self::PER_PAGE, false),
        ], 'admin');
    }

    public static function listQuery(): array
    {
        $input = new Input($_GET);
        return [
            'q' => mb_substr($input->raw('q'), 0, 100),
            'danh-muc' => ctype_digit($input->raw('danh-muc')) ? $input->raw('danh-muc') : '',
            'trang-thai' => in_array($input->raw('trang-thai'), ['active', 'hidden'], true) ? $input->raw('trang-thai') : '',
            'ton-kho' => $input->raw('ton-kho') === 'sap-het' ? 'sap-het' : '',
            'sap-xep' => array_key_exists($input->raw('sap-xep'), ProductRepository::SORTS) ? $input->raw('sap-xep') : '',
        ];
    }

    public static function filters(array $query): array
    {
        return ['q' => $query['q'], 'category_id' => $query['danh-muc'], 'status' => $query['trang-thai'], 'low_stock' => $query['ton-kho'] !== '', 'sort' => $query['sap-xep']];
    }

    public function export(): void
    {
        $query = self::listQuery();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="san-pham-' . date('Ymd-His') . '.csv"');
        $output = fopen('php://output', 'w');
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, ['Mã', 'Tên sản phẩm', 'Danh mục', 'Mô tả', 'Giá bán', 'Tồn kho', 'Mức báo sắp hết', 'Trạng thái', 'Ngày tạo', 'Ngày cập nhật'], ',', '"', '');
        $count = 0;
        foreach (ProductRepository::export(self::filters($query)) as $row) {
            $cells = [$row['sku'], $row['name'], $row['category_name'], $row['description'], $row['price'], $row['stock'], $row['low_stock_threshold'], $row['status'] === 'active' ? 'Đang bán' : 'Đang ẩn', $row['created_at'], $row['updated_at']];
            fputcsv($output, array_map(self::safeCell(...), $cells), ',', '"', '');
            $count++;
        }
        fclose($output);
        ActivityRepository::record('export', 'product', null, "Xuất $count sản phẩm ra CSV");
    }

    private static function safeCell(string|int $value): string
    {
        $text = (string) $value;
        return preg_match('/^[=+\-@\t\r]/', $text) ? "'" . $text : $text;
    }

    public function create(): void
    {
        $this->form(self::BLANK, []);
    }

    public function store(): void
    {
        [$data, $errors] = $this->validated(0);
        $files = $errors ? [] : $this->storeUploads($errors);
        if ($errors) {
            $this->form($data + self::BLANK, $errors, 422);
            return;
        }
        $data['slug'] = ProductRepository::uniqueSlug($data['name']);
        $id = ProductRepository::create($data);
        foreach ($files as $file) {
            ProductRepository::addImage($id, $file);
        }
        ActivityRepository::record('create', 'product', $id, "Thêm sản phẩm {$data['sku']} {$data['name']}");
        Cache::flush();
        Session::flash('ok', 'Đã thêm sản phẩm ' . $data['name'] . '.');
        View::redirect("/quan-tri/san-pham/$id");
    }

    public function edit(string $id): void
    {
        $this->form($this->findOrFail((int) $id), []);
    }

    public function update(string $id): void
    {
        $product = $this->findOrFail((int) $id);
        [$data, $errors] = $this->validated((int) $id);
        $files = $errors ? [] : $this->storeUploads($errors);
        if ($errors) {
            $this->form($data + $product, $errors, 422);
            return;
        }
        $data['slug'] = $data['name'] === $product['name'] ? $product['slug'] : ProductRepository::uniqueSlug($data['name'], (int) $id);
        ProductRepository::update((int) $id, $data);
        foreach ($files as $file) {
            ProductRepository::addImage((int) $id, $file);
        }
        ActivityRepository::record('update', 'product', (int) $id, self::describeChanges($product, $data, count($files)));
        Cache::flush();
        Session::flash('ok', 'Đã lưu thay đổi.');
        View::redirect("/quan-tri/san-pham/$id");
    }

    public function destroy(string $id): void
    {
        $product = $this->findOrFail((int) $id);
        $images = ProductRepository::images((int) $id);
        ProductRepository::delete((int) $id);
        foreach ($images as $image) {
            ImageService::remove($image['file_name']);
        }
        ActivityRepository::record('delete', 'product', (int) $id, "Xóa sản phẩm {$product['sku']} {$product['name']}");
        Cache::flush();
        Session::flash('ok', 'Đã xóa sản phẩm ' . $product['name'] . '.');
        View::redirect('/quan-tri/san-pham');
    }

    public function primaryImage(string $id, string $imageId): void
    {
        $image = $this->imageOrFail((int) $id, (int) $imageId);
        ProductRepository::setPrimaryImage((int) $id, (int) $image['id']);
        ActivityRepository::record('image', 'product', (int) $id, 'Đổi ảnh chính của sản phẩm');
        Cache::flush();
        Session::flash('ok', 'Đã đổi ảnh chính.');
        View::redirect("/quan-tri/san-pham/$id");
    }

    public function deleteImage(string $id, string $imageId): void
    {
        $image = $this->imageOrFail((int) $id, (int) $imageId);
        ProductRepository::removeImage((int) $id, $image);
        ImageService::remove($image['file_name']);
        ActivityRepository::record('image', 'product', (int) $id, 'Xóa một ảnh của sản phẩm');
        Cache::flush();
        Session::flash('ok', 'Đã xóa ảnh.');
        View::redirect("/quan-tri/san-pham/$id");
    }

    private function form(array $product, array $errors, int $status = 200): void
    {
        View::render('admin/product-form', [
            'title' => $product['id'] ? 'Sửa sản phẩm' : 'Thêm sản phẩm',
            'product' => $product, 'errors' => $errors,
            'categories' => CategoryRepository::all(),
            'images' => $product['id'] ? ProductRepository::images((int) $product['id']) : [],
        ], 'admin', $status);
    }

    private function validated(int $exceptId): array
    {
        $input = new Input($_POST);
        $data = [
            'sku' => mb_strtoupper($input->text('sku', 'mã sản phẩm', 3, 40)),
            'name' => $input->text('name', 'tên sản phẩm', 3, 180),
            'category_id' => $input->integer('category_id', 'danh mục', 1, PHP_INT_MAX),
            'description' => $input->text('description', 'mô tả', 10, 5000),
            'price' => $input->integer('price', 'giá bán', 1000, 2_000_000_000),
            'stock' => $input->integer('stock', 'tồn kho', 0, 1_000_000),
            'low_stock_threshold' => $input->integer('low_stock_threshold', 'mức báo sắp hết', 0, 1_000_000),
            'status' => $input->choice('status', 'trạng thái', ['active', 'hidden']),
            'specs' => $input->text('specs', 'thông số', 0, 5000),
            'is_featured' => $input->raw('is_featured') === '1' ? 1 : 0,
        ];
        foreach (array_filter(array_map('trim', preg_split('/\R/u', $data['specs']) ?: [])) as $line) {
            if (!isset($input->errors['specs']) && !preg_match('/^[^:]+:\s*\S/u', $line)) {
                $input->errors['specs'] = 'Mỗi dòng thông số cần theo dạng “Tên: giá trị”. Xem lại dòng “' . mb_substr($line, 0, 40) . '”.';
            }
        }
        if (!isset($input->errors['sku']) && !preg_match('/^[A-Z0-9-]+$/', $data['sku'])) {
            $input->errors['sku'] = 'Mã sản phẩm chỉ gồm chữ không dấu, số và dấu gạch ngang.';
        } elseif (!isset($input->errors['sku']) && ProductRepository::skuExists($data['sku'], $exceptId)) {
            $input->errors['sku'] = 'Mã này đã dùng cho sản phẩm khác.';
        }
        if (isset($input->errors['category_id']) || !CategoryRepository::find($data['category_id'])) {
            $input->errors['category_id'] = 'Hãy chọn danh mục.';
        }
        return [$data, $input->errors];
    }

    private function storeUploads(array &$errors): array
    {
        $stored = [];
        try {
            foreach (ImageService::uploads($_FILES['images'] ?? []) as $upload) {
                $stored[] = ImageService::storeUpload($upload);
            }
        } catch (RuntimeException $error) {
            array_map([ImageService::class, 'remove'], $stored);
            $errors['images'] = $error->getMessage();
            return [];
        }
        return $stored;
    }

    private static function describeChanges(array $before, array $after, int $newImages): string
    {
        $labels = ['sku' => 'mã', 'name' => 'tên', 'category_id' => 'danh mục', 'price' => 'giá', 'stock' => 'tồn kho', 'low_stock_threshold' => 'mức báo sắp hết', 'status' => 'trạng thái', 'is_featured' => 'nổi bật'];
        $changes = [];
        foreach ($labels as $field => $label) {
            if ((string) $before[$field] !== (string) $after[$field]) {
                $changes[] = "$label: {$before[$field]} thành {$after[$field]}";
            }
        }
        if ($before['description'] !== $after['description']) {
            $changes[] = 'mô tả';
        }
        if (trim((string) $before['specs']) !== $after['specs']) {
            $changes[] = 'thông số';
        }
        if ($newImages) {
            $changes[] = "thêm $newImages ảnh";
        }
        return "Sửa {$after['sku']}" . ($changes ? ' (' . implode('; ', $changes) . ')' : ' (không đổi nội dung)');
    }

    private function findOrFail(int $id): array
    {
        return ProductRepository::find($id) ?? throw new HttpException(404, 'Sản phẩm này không còn trong hệ thống.');
    }

    private function imageOrFail(int $productId, int $imageId): array
    {
        foreach (ProductRepository::images($productId) as $image) {
            if ((int) $image['id'] === $imageId) {
                return $image;
            }
        }
        throw new HttpException(404, 'Ảnh này không còn trong hệ thống.');
    }
}
