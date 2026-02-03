<?php

declare(strict_types=1);

namespace Service;

use OCA\FileTemplates\Db\Template;
use OCA\FileTemplates\Db\TemplateMapper;
use OCA\FileTemplates\Db\TemplateVersion;
use OCA\FileTemplates\Db\TemplateVersionMapper;
use OCA\FileTemplates\Service\TemplateService;
use OCP\Files\File;
use OCP\Files\Folder;
use OCP\Files\IAppData;
use OCP\Files\IRootFolder;
use OCP\Files\NotFoundException;
use OCP\Files\NotPermittedException;
use OCP\Files\SimpleFS\ISimpleFile;
use OCP\Files\SimpleFS\ISimpleFolder;
use OCP\IUser;
use OCP\IUserManager;
use OCP\IUserSession;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class TemplateServiceUploadCacheTest extends TestCase {
	public function testUploadCachesContentAndMetadataToAppData(): void {
		$tmpPath = (string)tempnam(sys_get_temp_dir(), 'ftc_');
		file_put_contents($tmpPath, 'hello-cache');

		$templateMapper = $this->createMock(TemplateMapper::class);
		$versionMapper = $this->createMock(TemplateVersionMapper::class);
		$rootFolder = $this->createMock(IRootFolder::class);
		$userSession = $this->createMock(IUserSession::class);
		$userManager = $this->createMock(IUserManager::class);
		$appData = $this->createMock(IAppData::class);
		$logger = $this->createMock(LoggerInterface::class);

		$user = $this->createMock(IUser::class);
		$user->method('getUID')->willReturn('u1');
		$userSession->method('getUser')->willReturn($user);

		$userFolder = $this->createMock(Folder::class);
		$rootFolder->method('getUserFolder')->with('u1')->willReturn($userFolder);

		$templatesFolder = $this->createMock(Folder::class);
		$userFolder->method('get')->with('FileTemplates')->willThrowException(new NotFoundException());
		$userFolder->method('newFolder')->with('FileTemplates')->willReturn($templatesFolder);

		$templatesFolder->method('nodeExists')->willReturn(false);

		$fileNode = $this->createMock(File::class);
		$fileNode->method('getId')->willReturn(123);
		$fileNode->expects($this->once())->method('putContent')->with('hello-cache');
		$templatesFolder->method('newFile')->willReturn($fileNode);

		$templateMapper->method('insert')->willReturnCallback(static function (Template $t): Template {
			$t->setId(10);
			return $t;
		});
		$templateMapper->method('update')->willReturnCallback(static fn (Template $t) => $t);

		$versionMapper->method('insert')->willReturnCallback(static function (TemplateVersion $v): TemplateVersion {
			$v->setId(20);
			return $v;
		});

		$memoryFolder = new MemorySimpleFolder('templates');
		$appData->method('getFolder')->with('templates')->willReturn($memoryFolder);

		$service = new TemplateService(
			$templateMapper,
			$versionMapper,
			$rootFolder,
			$userSession,
			$userManager,
			$appData,
			$logger
		);

		$result = $service->uploadTemplate([
			'tmp_name' => $tmpPath,
			'name' => 'a.docx',
			'error' => UPLOAD_ERR_OK,
		], 'My Template', 0);

		$this->assertSame(10, $result['id']);
		$this->assertSame(123, $result['fileId']);
		$this->assertSame(20, $result['versionId']);
		$this->assertTrue($result['cached']);
		$this->assertNull($result['cacheError']);

		$cacheName = '20_My Template.docx';
		$this->assertTrue($memoryFolder->fileExists($cacheName));
		$this->assertSame('hello-cache', $memoryFolder->getFile($cacheName)->getContent());

		$metaName = $cacheName . '.meta.json';
		$this->assertTrue($memoryFolder->fileExists($metaName));
		$meta = json_decode($memoryFolder->getFile($metaName)->getContent(), true, 512, JSON_THROW_ON_ERROR);

		$this->assertSame(10, $meta['templateId']);
		$this->assertSame(20, $meta['versionId']);
		$this->assertSame(123, $meta['fileId']);
		$this->assertSame('My Template.docx', $meta['fileName']);
		$this->assertSame('DOCX', $meta['fileExt']);
		$this->assertSame('a.docx', $meta['originalName']);
		$this->assertSame('u1', $meta['uploadedBy']);
		$this->assertSame(0, $meta['parentId']);
		$this->assertIsInt($meta['uploadedAt']);
		$this->assertGreaterThan(0, $meta['uploadedAt']);
	}

	public function testUploadFallsBackWhenCachingFails(): void {
		$tmpPath = (string)tempnam(sys_get_temp_dir(), 'ftc_');
		file_put_contents($tmpPath, 'hello-cache');

		$templateMapper = $this->createMock(TemplateMapper::class);
		$versionMapper = $this->createMock(TemplateVersionMapper::class);
		$rootFolder = $this->createMock(IRootFolder::class);
		$userSession = $this->createMock(IUserSession::class);
		$userManager = $this->createMock(IUserManager::class);
		$appData = $this->createMock(IAppData::class);
		$logger = $this->createMock(LoggerInterface::class);

		$user = $this->createMock(IUser::class);
		$user->method('getUID')->willReturn('u1');
		$userSession->method('getUser')->willReturn($user);

		$userFolder = $this->createMock(Folder::class);
		$rootFolder->method('getUserFolder')->with('u1')->willReturn($userFolder);

		$templatesFolder = $this->createMock(Folder::class);
		$userFolder->method('get')->with('FileTemplates')->willThrowException(new NotFoundException());
		$userFolder->method('newFolder')->with('FileTemplates')->willReturn($templatesFolder);
		$templatesFolder->method('nodeExists')->willReturn(false);

		$fileNode = $this->createMock(File::class);
		$fileNode->method('getId')->willReturn(123);
		$templatesFolder->method('newFile')->willReturn($fileNode);

		$templateMapper->method('insert')->willReturnCallback(static function (Template $t): Template {
			$t->setId(10);
			return $t;
		});
		$templateMapper->method('update')->willReturnCallback(static fn (Template $t) => $t);

		$versionMapper->method('insert')->willReturnCallback(static function (TemplateVersion $v): TemplateVersion {
			$v->setId(20);
			return $v;
		});

		$appData->method('getFolder')->with('templates')->willReturn(new ThrowingSimpleFolder('templates'));
		$logger->expects($this->atLeastOnce())->method('warning');

		$service = new TemplateService(
			$templateMapper,
			$versionMapper,
			$rootFolder,
			$userSession,
			$userManager,
			$appData,
			$logger
		);

		$result = $service->uploadTemplate([
			'tmp_name' => $tmpPath,
			'name' => 'a.docx',
			'error' => UPLOAD_ERR_OK,
		], 'My Template', 0);

		$this->assertSame(10, $result['id']);
		$this->assertFalse($result['cached']);
		$this->assertNotNull($result['cacheError']);
	}
}

final class MemorySimpleFolder implements ISimpleFolder {
	/** @var array<string, MemorySimpleFile> */
	private array $files = [];

	/** @var array<string, MemorySimpleFolder> */
	private array $folders = [];

	public function __construct(
		private string $name,
	) {
	}

	public function getDirectoryListing(): array {
		return array_values($this->files);
	}

	public function fileExists(string $name): bool {
		return array_key_exists($name, $this->files);
	}

	public function getFile(string $name): ISimpleFile {
		if (!$this->fileExists($name)) {
			throw new NotFoundException();
		}
		return $this->files[$name];
	}

	public function newFile(string $name, $content = null): ISimpleFile {
		$file = new MemorySimpleFile($name, $content === null ? '' : (string)$content);
		$this->files[$name] = $file;
		return $file;
	}

	public function delete(): void {
		$this->files = [];
		$this->folders = [];
	}

	public function getName(): string {
		return $this->name;
	}

	public function getFolder(string $name): ISimpleFolder {
		if (!array_key_exists($name, $this->folders)) {
			throw new NotFoundException();
		}
		return $this->folders[$name];
	}

	public function newFolder(string $path): ISimpleFolder {
		$folder = new MemorySimpleFolder($path);
		$this->folders[$path] = $folder;
		return $folder;
	}
}

final class MemorySimpleFile implements ISimpleFile {
	private int $mtime;

	public function __construct(
		private string $name,
		private string $content,
	) {
		$this->mtime = time();
	}

	public function getName(): string {
		return $this->name;
	}

	public function getSize(): int|float {
		return strlen($this->content);
	}

	public function getETag(): string {
		return sha1($this->content);
	}

	public function getMTime(): int {
		return $this->mtime;
	}

	public function getContent(): string {
		return $this->content;
	}

	public function putContent($data): void {
		$this->content = (string)$data;
		$this->mtime = time();
	}

	public function delete(): void {
		$this->content = '';
		$this->mtime = time();
	}

	public function getMimeType(): string {
		return 'application/octet-stream';
	}

	public function getExtension(): string {
		return (string)pathinfo($this->name, PATHINFO_EXTENSION);
	}

	public function read() {
		$stream = fopen('php://temp', 'r+');
		if ($stream === false) {
			return false;
		}
		fwrite($stream, $this->content);
		rewind($stream);
		return $stream;
	}

	public function write() {
		return false;
	}
}

final class ThrowingSimpleFolder implements ISimpleFolder {
	public function __construct(
		private string $name,
	) {
	}

	public function getDirectoryListing(): array {
		return [];
	}

	public function fileExists(string $name): bool {
		return false;
	}

	public function getFile(string $name): ISimpleFile {
		throw new NotFoundException();
	}

	public function newFile(string $name, $content = null): ISimpleFile {
		throw new NotPermittedException();
	}

	public function delete(): void {
	}

	public function getName(): string {
		return $this->name;
	}

	public function getFolder(string $name): ISimpleFolder {
		throw new NotFoundException();
	}

	public function newFolder(string $path): ISimpleFolder {
		throw new NotPermittedException();
	}
}
