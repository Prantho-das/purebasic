<?php

namespace Tests\Unit;

use App\Support\SafeUpload;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SafeUploadTest extends TestCase
{
    const DIR = 'uploads/_safeupload_test';

    protected function tearDown()
    {
        foreach (glob(public_path(self::DIR) . '/*') ?: [] as $f) {
            unlink($f);
        }
        @rmdir(public_path(self::DIR));
        parent::tearDown();
    }

    private function upload($bytes, $clientName)
    {
        $path = tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($path, $bytes);
        return new UploadedFile($path, $clientName, null, null, true);
    }

    private function png()
    {
        return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
    }

    public function test_a_real_image_is_stored_with_an_extension_from_its_content()
    {
        $name = SafeUpload::image($this->upload($this->png(), 'photo.php'), self::DIR, 'lc_image');

        $this->assertRegExp('/^lc_image[A-Za-z0-9]{24}\.png$/', $name);
        $this->assertFileExists(public_path(self::DIR . '/' . $name));
    }

    public function test_php_code_named_as_an_image_is_refused()
    {
        $this->expectException(ValidationException::class);
        SafeUpload::image($this->upload('<?php echo "x";', 'cat.jpg'), self::DIR, 'lc_image');
    }

    public function test_image_polyglot_with_php_name_is_stored_as_an_image_not_php()
    {
        $name = SafeUpload::image($this->upload("GIF89a<?php echo 'x'; ?>", 'shell.php'), self::DIR, 'x');
        $this->assertStringEndsWith('.gif', $name);
    }

    public function test_pdf_only_accepts_pdf()
    {
        $this->assertStringEndsWith('.pdf', SafeUpload::save($this->upload("%PDF-1.4\n%%EOF", 'a.exe'), self::DIR, 'p', SafeUpload::PDF, 'pdf'));
        $this->expectException(ValidationException::class);
        SafeUpload::save($this->upload($this->png(), 'a.pdf'), self::DIR, 'p', SafeUpload::PDF, 'pdf');
    }

    public function test_upload_folders_block_scripts()
    {
        foreach (['public/uploads/.htaccess', 'storage/app/public/.htaccess'] as $f) {
            $this->assertContains('php', file_get_contents(base_path($f)), $f);
            $this->assertContains('Require all denied', file_get_contents(base_path($f)), $f);
        }
    }
}
