<?php
declare(strict_types=1);

require_once __DIR__ . '/../public/partials/prices.php';

/** Sīki īsti attēli testiem (1x1 px; WIDE ir 6000x1 px). */
const IMG_FIXTURES = [
    'png'  => 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVR4nGM4IScHAAK2AQU0pnWqAAAAAElFTkSuQmCC',
    'jpg'  => '/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/2wBDAQkJCQwLDBgNDRgyIRwhMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjL/wAARCAABAAEDASIAAhEBAxEB/8QAHwAAAQUBAQEBAQEAAAAAAAAAAAECAwQFBgcICQoL/8QAtRAAAgEDAwIEAwUFBAQAAAF9AQIDAAQRBRIhMUEGE1FhByJxFDKBkaEII0KxwRVS0fAkM2JyggkKFhcYGRolJicoKSo0NTY3ODk6Q0RFRkdISUpTVFVWV1hZWmNkZWZnaGlqc3R1dnd4eXqDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uHi4+Tl5ufo6erx8vP09fb3+Pn6/8QAHwEAAwEBAQEBAQEBAQAAAAAAAAECAwQFBgcICQoL/8QAtREAAgECBAQDBAcFBAQAAQJ3AAECAxEEBSExBhJBUQdhcRMiMoEIFEKRobHBCSMzUvAVYnLRChYkNOEl8RcYGRomJygpKjU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6goOEhYaHiImKkpOUlZaXmJmaoqOkpaanqKmqsrO0tba3uLm6wsPExcbHyMnK0tPU1dbX2Nna4uPk5ebn6Onq8vP09fb3+Pn6/9oADAMBAAIRAxEAPwDkKKKK8U/TD//Z',
    'webp' => 'UklGRjoAAABXRUJQVlA4IC4AAACwAQCdASoBAAEAAUAmJaACdLoABDAAAP7x3I/4DdfFtMv/vYL/3YL/3YL/WwAA',
    'gif'  => 'R0lGODdhAQABAIAAAAAAAAAAACwAAAAAAQABAAAIBAABBAQAOw==',
    'wide' => 'iVBORw0KGgoAAAANSUhEUgAAF3AAAAABAQAAAACpKMbKAAAAD0lEQVR4nGNgGAWjYMQAAALvAAEbWJ/4AAAAAElFTkSuQmCC',
];

/** Ieraksta fiksētu bildi pagaidu failā un atgriež ceļu. */
function image_tmp(string $bytes): string
{
    $path = tempnam(sys_get_temp_dir(), 'pcpp');
    file_put_contents($path, $bytes);
    return $path;
}
function image_bytes(string $key): string
{
    return (string) base64_decode(IMG_FIXTURES[$key], true);
}

function test_image_inspect_accepts_png_jpg_and_webp(): void
{
    foreach (['png', 'jpg', 'webp'] as $ext) {
        $path = image_tmp(image_bytes($ext));
        $r = ImageStore::inspect($path, (int) filesize($path));
        unlink($path);
        assertTrue($r['ok'], "$ext should be accepted: " . (string) $r['error']);
        assertSame($ext, $r['ext']);
    }
}

function test_image_inspect_rejects_gif_text_empty_and_fake_images(): void
{
    $gif = image_tmp(image_bytes('gif'));
    assertTrue(!ImageStore::inspect($gif, (int) filesize($gif))['ok'], 'gif rejected');
    unlink($gif);

    $php = image_tmp('<?php echo "hacked"; ?>');
    assertTrue(!ImageStore::inspect($php, (int) filesize($php))['ok'], 'script text rejected');
    unlink($php);

    $empty = image_tmp('');
    assertTrue(!ImageStore::inspect($empty, 0)['ok'], 'empty rejected');
    unlink($empty);
}

function test_image_inspect_rejects_too_big_file_and_too_wide_image(): void
{
    $png = image_tmp(image_bytes('png'));
    assertTrue(!ImageStore::inspect($png, ImageStore::MAX_BYTES + 1)['ok'], 'over size limit');
    unlink($png);

    $wide = image_tmp(image_bytes('wide'));
    assertTrue(!ImageStore::inspect($wide, (int) filesize($wide))['ok'], '6000 px wide is refused');
    unlink($wide);
}

function test_image_check_upload_maps_php_upload_errors(): void
{
    assertTrue(ImageStore::checkUpload(['error' => UPLOAD_ERR_INI_SIZE], false) !== null, 'ini size');
    assertTrue(ImageStore::checkUpload(['error' => UPLOAD_ERR_PARTIAL], false) !== null, 'partial');
    assertTrue(ImageStore::checkUpload(['error' => UPLOAD_ERR_CANT_WRITE], false) !== null, 'cant write');

    $png = image_tmp(image_bytes('png'));
    assertSame(null, ImageStore::checkUpload(['error' => UPLOAD_ERR_OK, 'tmp_name' => $png, 'size' => filesize($png)], false));
    unlink($png);

    $txt = image_tmp('nav bilde');
    assertTrue(ImageStore::checkUpload(['error' => UPLOAD_ERR_OK, 'tmp_name' => $txt, 'size' => filesize($txt)], false) !== null, 'text file refused');
    unlink($txt);
}

function test_image_check_upload_requires_a_real_http_upload_by_default(): void
{
    $png = image_tmp(image_bytes('png'));
    // Fails, kas nav nācis ar HTTP augšupielādi (is_uploaded_file), netiek pieņemts.
    assertTrue(ImageStore::checkUpload(['error' => UPLOAD_ERR_OK, 'tmp_name' => $png, 'size' => filesize($png)]) !== null, 'not an HTTP upload');
    unlink($png);
}

function test_image_new_name_is_random_and_safe(): void
{
    $a = ImageStore::newName('png');
    $b = ImageStore::newName('png');
    assertTrue($a !== $b, 'names differ');
    assertTrue(ImageStore::isSafeName($a), "generated name is safe: $a");
    assertTrue(str_ends_with($a, '.png'), 'extension kept');
}

function test_image_is_safe_name_rejects_paths_and_odd_extensions(): void
{
    assertTrue(ImageStore::isSafeName('0123456789abcdef01234567.webp'), 'valid');
    foreach (['../evil.png', '..\\evil.png', 'abc.png', '0123456789abcdef01234567.php', '0123456789abcdef01234567.png.php', '/etc/passwd', '', '0123456789abcdef01234567.gif'] as $bad) {
        assertTrue(!ImageStore::isSafeName($bad), "unsafe: $bad");
    }
}

function test_image_url_for_returns_null_for_unsafe_names(): void
{
    config_override(['base_url' => 'http://localhost/pc-part-picker/public']);
    assertSame('http://localhost/pc-part-picker/public/uploads/components/0123456789abcdef01234567.jpg', ImageStore::urlFor('0123456789abcdef01234567.jpg'));
    assertSame(null, ImageStore::urlFor('../x.png'));
    assertSame(null, ImageStore::urlFor(null));
}

function test_component_img_helper_renders_escaped_tag_or_nothing(): void
{
    config_override(['base_url' => 'http://localhost/pc-part-picker/public']);
    $html = component_img(['name' => 'AMD "Ryzen" <7>', 'image' => '0123456789abcdef01234567.png']);
    assertTrue(str_contains($html, '<img'), 'has img');
    assertTrue(str_contains($html, 'alt="AMD &quot;Ryzen&quot; &lt;7&gt;"'), 'alt is escaped');
    assertTrue(str_contains($html, 'loading="lazy"'), 'lazy loading');
    assertSame('', component_img(['name' => 'X', 'image' => null]));
    assertSame('', component_img(['name' => 'X']));
    assertSame('', component_img(['name' => 'X', 'image' => '../../etc/passwd']));
}

function test_image_set_image_roundtrip_in_database(): void
{
    needDb();
    config_override(['db' => ['dsn' => (string) getenv('PCPP_TEST_DSN'), 'user' => getenv('PCPP_TEST_USER') ?: 'root', 'pass' => getenv('PCPP_TEST_PASS') ?: '']]);
    $pdo = Db::pdo();
    $pdo->exec("INSERT INTO components (category_id, name, brand) VALUES (1, 'TEST IMAGE PART', 'Test')");
    $id = (int) $pdo->lastInsertId();
    try {
        assertTrue(ComponentRepository::setImage($id, '0123456789abcdef01234567.png'), 'set works');
        assertSame('0123456789abcdef01234567.png', ComponentRepository::find($id)['image']);
        assertTrue(!ComponentRepository::setImage($id, '../evil.png'), 'unsafe name refused');
        assertSame('0123456789abcdef01234567.png', ComponentRepository::find($id)['image'], 'unchanged after refusal');
        assertTrue(ComponentRepository::setImage($id, null), 'clear works');
        assertSame(null, ComponentRepository::find($id)['image']);
    } finally {
        $pdo->prepare('DELETE FROM components WHERE id = ?')->execute([$id]);
    }
}
