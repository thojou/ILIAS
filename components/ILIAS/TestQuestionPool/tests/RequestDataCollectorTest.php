<?php

/**
 * This file is part of ILIAS, a powerful learning management system
 * published by ILIAS open source e-Learning e.V.
 *
 * ILIAS is licensed with the GPL-3.0,
 * see https://www.gnu.org/licenses/gpl-3.0.en.html
 * You should have received a copy of said license along with the
 * source code, too.
 *
 * If this is not the case or you just want to try ILIAS, you'll find
 * us at:
 * https://www.ilias.de
 * https://github.com/ILIAS-eLearning
 *
 *********************************************************************/

declare(strict_types=1);

use GuzzleHttp\Psr7\ServerRequest;
use GuzzleHttp\Psr7\UploadedFile;
use ILIAS\FileUpload\FileUpload;
use ILIAS\HTTP\Services;
use ILIAS\Refinery\Factory;
use ILIAS\TestQuestionPool\RequestDataCollector;
use PHPUnit\Framework\Attributes\DataProvider;

final class RequestDataCollectorTest extends assBaseTestCase
{
    private const string UPLOAD_FILE = '/tmp/ilias-48703-matching-upload.txt';

    public static function nonOkUploadErrors(): array
    {
        return [
            'no file' => [UPLOAD_ERR_NO_FILE],
            'ini size' => [UPLOAD_ERR_INI_SIZE],
        ];
    }

    #[DataProvider('nonOkUploadErrors')]
    public function testNonOkUploadReturnsNull(int $error): void
    {
        $collector = $this->collector([
            'definitions' => [
                'image' => [
                    0 => new UploadedFile('', null, $error),
                ],
            ],
        ]);

        $filename = $collector->getUploadFilename(['definitions', 'image'], 0);

        $this->assertNull($filename);
    }

    public function testSuccessfulUploadReturnsTempPath(): void
    {
        file_put_contents(self::UPLOAD_FILE, 'ok');
        $collector = $this->collector([
            'terms' => [
                'image' => [
                    1 => new UploadedFile(self::UPLOAD_FILE, null, UPLOAD_ERR_OK),
                ],
            ],
        ]);

        $filename = $collector->getUploadFilename(['terms', 'image'], 1);

        $this->assertSame(self::UPLOAD_FILE, $filename);
    }

    public function testMissingUploadKeyReturnsNull(): void
    {
        $collector = $this->collector([]);

        $filename = $collector->getUploadFilename(['definitions', 'image'], 0);

        $this->assertNull($filename);
    }

    private function collector(array $uploaded_files): RequestDataCollector
    {
        $request = (new ServerRequest('POST', '/'))
            ->withUploadedFiles($uploaded_files);
        $http = $this->createStub(Services::class);
        $http->method('request')->willReturn($request);

        return new RequestDataCollector(
            $http,
            $this->createStub(Factory::class),
            $this->createStub(FileUpload::class),
        );
    }

    protected function tearDown(): void
    {
        if (is_file(self::UPLOAD_FILE)) {
            unlink(self::UPLOAD_FILE);
        }

        parent::tearDown();
    }
}
