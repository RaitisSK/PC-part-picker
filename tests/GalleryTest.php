<?php
declare(strict_types=1);

require_once __DIR__ . '/../public/partials/prices.php';

const GAL_A = 'aaaaaaaaaaaaaaaaaaaaaaaa.png';
const GAL_B = 'bbbbbbbbbbbbbbbbbbbbbbbb.jpg';
const GAL_C = 'cccccccccccccccccccccccc.webp';
const GAL_D = 'dddddddddddddddddddddddd.png';

function test_gallery_normalize_files_flattens_multi_upload(): void
{
    $files = [
        'name' => ['a.png', '', 'c.jpg'], 'type' => ['image/png', '', 'image/jpeg'],
        'tmp_name' => ['/t/1', '', '/t/3'], 'error' => [UPLOAD_ERR_OK, UPLOAD_ERR_NO_FILE, UPLOAD_ERR_OK], 'size' => [10, 0, 30],
    ];
    $r = ImageStore::normalizeFiles($files);
    assertSame(2, count($r), 'empty slot is skipped');
    assertSame('/t/1', $r[0]['tmp_name']);
    assertSame('/t/3', $r[1]['tmp_name']);
    assertSame(30, $r[1]['size']);
    assertSame('c.jpg', $r[1]['name']);
}

function test_gallery_normalize_files_handles_single_and_empty_input(): void
{
    assertSame([], ImageStore::normalizeFiles([]));
    assertSame([], ImageStore::normalizeFiles(['name' => '', 'type' => '', 'tmp_name' => '', 'error' => UPLOAD_ERR_NO_FILE, 'size' => 0]));
    $one = ImageStore::normalizeFiles(['name' => 'a.png', 'type' => 'image/png', 'tmp_name' => '/t/1', 'error' => UPLOAD_ERR_OK, 'size' => 5]);
    assertSame(1, count($one));
    assertSame('/t/1', $one[0]['tmp_name']);
}

function test_gallery_post_too_large_compares_with_ini_quantity(): void
{
    assertTrue(ImageStore::postTooLarge(9_000_000, '8M'), '9 MB over 8M');
    assertTrue(!ImageStore::postTooLarge(1000, '8M'), 'small is fine');
    assertTrue(ImageStore::postTooLarge(21_000_000, '20M'), '21 MB over 20M');
    assertTrue(!ImageStore::postTooLarge(99_000_000, '0'), '0 means unlimited');
}

function test_gallery_can_add_respects_the_limit(): void
{
    assertTrue(ImageStore::canAdd(0, ImageStore::MAX_EXTRA), 'fill from empty');
    assertTrue(ImageStore::canAdd(3, ImageStore::MAX_EXTRA - 3), 'exactly at the limit');
    assertTrue(!ImageStore::canAdd(3, ImageStore::MAX_EXTRA - 2), 'one too many');
    assertTrue(!ImageStore::canAdd(ImageStore::MAX_EXTRA, 1), 'already full');
    assertTrue(ImageStore::canAdd(5, 0), 'adding nothing is fine');
}

function test_gallery_component_img_carries_all_urls_and_drops_unsafe_ones(): void
{
    config_override(['base_url' => 'http://localhost/pc-part-picker/public']);
    $c = ['name' => 'X', 'image' => GAL_A, 'images' => [GAL_B, '../evil.png', GAL_C]];
    $urls = component_image_urls($c);
    assertSame(3, count($urls), 'main + 2 safe extras');
    assertTrue(str_ends_with($urls[0], GAL_A), 'main first');
    assertTrue(str_ends_with($urls[2], GAL_C), 'order kept');

    $html = component_img($c);
    assertTrue(str_contains($html, 'data-gallery="'), 'has gallery attribute');
    assertTrue(str_contains($html, 'data-full="'), 'has full attribute');
    assertTrue(str_contains($html, GAL_B), 'gallery lists extras');
    assertTrue(!str_contains($html, 'evil'), 'unsafe name never rendered');
}

function test_gallery_component_img_single_image_has_no_gallery_list(): void
{
    config_override(['base_url' => 'http://localhost/pc-part-picker/public']);
    $html = component_img(['name' => 'X', 'image' => GAL_A, 'images' => []]);
    assertTrue(str_contains($html, 'data-full="'), 'still zoomable');
    assertTrue(!str_contains($html, 'data-gallery'), 'no gallery attribute for one picture');
    assertSame([], component_image_urls(['name' => 'X']));
}

function gallery_setup(): int
{
    needDb();
    config_override(['db' => ['dsn' => (string) getenv('PCPP_TEST_DSN'), 'user' => getenv('PCPP_TEST_USER') ?: 'root', 'pass' => getenv('PCPP_TEST_PASS') ?: '']]);
    $pdo = Db::pdo();
    $pdo->exec("INSERT INTO components (category_id, name, brand) VALUES (1, 'TEST GALLERY PART', 'Test')");
    return (int) $pdo->lastInsertId();
}
function gallery_cleanup(int $id): void
{
    Db::pdo()->prepare('DELETE FROM components WHERE id = ?')->execute([$id]);
}

function test_gallery_repo_add_list_and_remove_images(): void
{
    $id = gallery_setup();
    try {
        assertTrue(ComponentRepository::addImages($id, [GAL_A, GAL_B, GAL_C]), 'add three');
        assertSame([GAL_A, GAL_B, GAL_C], ComponentRepository::imageFiles([$id])[$id], 'order is insertion order');
        assertTrue(!ComponentRepository::addImages($id, ['../x.png']), 'unsafe name refused');
        assertSame(3, count(ComponentRepository::extraImages($id)), 'nothing added by the refused call');

        $rows = ComponentRepository::extraImages($id);
        assertSame([], ComponentRepository::removeImages($id + 999999, [$rows[0]['id']]), 'other component cannot remove it');
        assertSame([GAL_B], ComponentRepository::removeImages($id, [$rows[1]['id']]), 'returns removed file name');
        assertSame([GAL_A, GAL_C], ComponentRepository::imageFiles([$id])[$id]);
        assertSame([GAL_A, GAL_C], ComponentRepository::find($id)['images'], 'find() attaches extras');
    } finally {
        gallery_cleanup($id);
    }
}

function test_gallery_repo_promote_swaps_main_and_extra(): void
{
    $id = gallery_setup();
    try {
        ComponentRepository::setImage($id, GAL_D);
        ComponentRepository::addImages($id, [GAL_A, GAL_B]);
        $first = ComponentRepository::extraImages($id)[0];
        assertTrue(ComponentRepository::promoteImage($id, (int) $first['id']), 'promote works');
        $c = ComponentRepository::find($id);
        assertSame(GAL_A, $c['image'], 'extra became main');
        assertSame([GAL_D, GAL_B], $c['images'], 'old main took its place');
        assertTrue(!ComponentRepository::promoteImage($id + 999999, (int) $first['id']), 'foreign component refused');
    } finally {
        gallery_cleanup($id);
    }
}

function test_gallery_repo_ensure_main_promotes_first_extra_when_main_is_missing(): void
{
    $id = gallery_setup();
    try {
        ComponentRepository::addImages($id, [GAL_B, GAL_C]);
        ComponentRepository::ensureMain($id);
        $c = ComponentRepository::find($id);
        assertSame(GAL_B, $c['image']);
        assertSame([GAL_C], $c['images']);
        ComponentRepository::ensureMain($id);
        assertSame(GAL_B, ComponentRepository::find($id)['image'], 'existing main is left alone');
        assertSame([GAL_B, GAL_C], ComponentRepository::allFiles($id), 'allFiles = main + extras (for deleting)');
    } finally {
        gallery_cleanup($id);
    }
}
