<?php

declare(strict_types=1);

namespace Service;

use OCA\FileTemplates\Db\TemplateMapper;
use OCA\FileTemplates\Db\TemplateVersion;
use OCA\FileTemplates\Db\TemplateVersionMapper;
use OCA\FileTemplates\Service\TemplateService;
use OCP\Files\File;
use OCP\Files\Folder;
use OCP\Files\IAppData;
use OCP\Files\IRootFolder;
use OCP\Files\NotFoundException;
use OCP\Files\SimpleFS\ISimpleFile;
use OCP\IUser;
use OCP\IUserManager;
use OCP\IUserSession;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class TemplateServicePreviewTest extends TestCase {
	public function testPreparePreviewUsesAppDataAndCreatesPerUserFile(): void {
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

		$version = new TemplateVersion();
		$version->setId(20);
		$version->setTemplateId(10);
		$version->setFileId(123);
		$version->setFileName('My Template.docx');
		$version->setFileExt('DOCX');

		$versionMapper->method('findCurrentByTemplate')->with(10)->willReturn($version);

		$cacheFolder = $this->createMock(\OCP\Files\SimpleFS\ISimpleFolder::class);
		$appData->method('getFolder')->with('templates')->willReturn($cacheFolder);

		$cacheFile = $this->createMock(ISimpleFile::class);
		$cacheFolder->method('getFile')->with('20_My Template.docx')->willReturn($cacheFile);
		$cacheFile->method('getContent')->willReturn('preview-data');

		$userFolder = $this->createMock(Folder::class);
		$rootFolder->method('getUserFolder')->with('u1')->willReturn($userFolder);

		$templatesRoot = $this->createMock(Folder::class);
		$userFolder->method('get')->with('FileTemplates')->willThrowException(new NotFoundException());
		$userFolder->method('newFolder')->with('FileTemplates')->willReturn($templatesRoot);

		$previewFolder = $this->createMock(Folder::class);
		$templatesRoot->method('get')->with('.preview')->willThrowException(new NotFoundException());
		$templatesRoot->method('newFolder')->with('.preview')->willReturn($previewFolder);

		$previewFolder->method('nodeExists')->willReturn(false);

		$previewFile = $this->createMock(File::class);
		$previewFile->method('getId')->willReturn(999);
		$previewFile->method('getPath')->willReturn('/u1/files/FileTemplates/.preview/10_20_My Template.docx');

		$previewFolder->method('newFile')->with('10_20_My Template.docx')->willReturn($previewFile);

		$service = new TemplateService(
			$templateMapper,
			$versionMapper,
			$rootFolder,
			$userSession,
			$userManager,
			$appData,
			$logger
		);

		$result = $service->preparePreviewFile(10);

		$this->assertSame(999, $result['fileId']);
		$this->assertSame('/u1/files/FileTemplates/.preview/10_20_My Template.docx', $result['path']);
	}

	public function testPreparePreviewReturnsExistingFileWhenPresent(): void {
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

		$version = new TemplateVersion();
		$version->setId(20);
		$version->setTemplateId(10);
		$version->setFileId(123);
		$version->setFileName('My Template.docx');
		$version->setFileExt('DOCX');

		$versionMapper->method('findCurrentByTemplate')->with(10)->willReturn($version);

		$cacheFolder = $this->createMock(\OCP\Files\SimpleFS\ISimpleFolder::class);
		$appData->method('getFolder')->with('templates')->willReturn($cacheFolder);

		$cacheFile = $this->createMock(ISimpleFile::class);
		$cacheFolder->method('getFile')->with('20_My Template.docx')->willReturn($cacheFile);

		$userFolder = $this->createMock(Folder::class);
		$rootFolder->method('getUserFolder')->with('u1')->willReturn($userFolder);

		$templatesRoot = $this->createMock(Folder::class);
		$userFolder->method('get')->with('FileTemplates')->willReturn($templatesRoot);

		$previewFolder = $this->createMock(Folder::class);
		$templatesRoot->method('get')->with('.preview')->willReturn($previewFolder);

		$previewFolder->method('nodeExists')->with('10_20_My Template.docx')->willReturn(true);

		$existingFile = $this->createMock(File::class);
		$existingFile->method('getId')->willReturn(999);
		$existingFile->method('getPath')->willReturn('/u1/files/FileTemplates/.preview/10_20_My Template.docx');

		$previewFolder->method('get')->with('10_20_My Template.docx')->willReturn($existingFile);

		$service = new TemplateService(
			$templateMapper,
			$versionMapper,
			$rootFolder,
			$userSession,
			$userManager,
			$appData,
			$logger
		);

		$result = $service->preparePreviewFile(10);

		$this->assertSame(999, $result['fileId']);
		$this->assertSame('/u1/files/FileTemplates/.preview/10_20_My Template.docx', $result['path']);
	}

	public function testPreparePreviewIsolatedBetweenUsers(): void {
		$templateMapper = $this->createMock(TemplateMapper::class);
		$versionMapper = $this->createMock(TemplateVersionMapper::class);
		$rootFolder = $this->createMock(IRootFolder::class);
		$userSession = $this->createMock(IUserSession::class);
		$userManager = $this->createMock(IUserManager::class);
		$appData = $this->createMock(IAppData::class);
		$logger = $this->createMock(LoggerInterface::class);

		$u1 = $this->createMock(IUser::class);
		$u1->method('getUID')->willReturn('u1');
		$u2 = $this->createMock(IUser::class);
		$u2->method('getUID')->willReturn('u2');
		$userSession->method('getUser')->willReturnOnConsecutiveCalls($u1, $u2);

		$version = new TemplateVersion();
		$version->setId(20);
		$version->setTemplateId(10);
		$version->setFileId(123);
		$version->setFileName('My Template.docx');
		$version->setFileExt('DOCX');
		$versionMapper->method('findCurrentByTemplate')->with(10)->willReturn($version);

		$cacheFolder = $this->createMock(\OCP\Files\SimpleFS\ISimpleFolder::class);
		$appData->method('getFolder')->with('templates')->willReturn($cacheFolder);

		$cacheFile = $this->createMock(ISimpleFile::class);
		$cacheFolder->method('getFile')->with('20_My Template.docx')->willReturn($cacheFile);
		$cacheFile->method('getContent')->willReturn('preview-data');

		$u1Folder = $this->createMock(Folder::class);
		$u2Folder = $this->createMock(Folder::class);
		$rootFolder->method('getUserFolder')->willReturnMap([
			['u1', $u1Folder],
			['u2', $u2Folder],
		]);

		$u1Templates = $this->createMock(Folder::class);
		$u1Preview = $this->createMock(Folder::class);
		$u1Folder->method('get')->with('FileTemplates')->willReturn($u1Templates);
		$u1Templates->method('get')->with('.preview')->willReturn($u1Preview);
		$u1Preview->method('nodeExists')->with('10_20_My Template.docx')->willReturn(false);
		$u1File = $this->createMock(File::class);
		$u1File->method('getId')->willReturn(111);
		$u1File->method('getPath')->willReturn('/u1/files/FileTemplates/.preview/10_20_My Template.docx');
		$u1Preview->method('newFile')->with('10_20_My Template.docx')->willReturn($u1File);

		$u2Templates = $this->createMock(Folder::class);
		$u2Preview = $this->createMock(Folder::class);
		$u2Folder->method('get')->with('FileTemplates')->willReturn($u2Templates);
		$u2Templates->method('get')->with('.preview')->willReturn($u2Preview);
		$u2Preview->method('nodeExists')->with('10_20_My Template.docx')->willReturn(false);
		$u2File = $this->createMock(File::class);
		$u2File->method('getId')->willReturn(222);
		$u2File->method('getPath')->willReturn('/u2/files/FileTemplates/.preview/10_20_My Template.docx');
		$u2Preview->method('newFile')->with('10_20_My Template.docx')->willReturn($u2File);

		$service = new TemplateService(
			$templateMapper,
			$versionMapper,
			$rootFolder,
			$userSession,
			$userManager,
			$appData,
			$logger
		);

		$r1 = $service->preparePreviewFile(10);
		$r2 = $service->preparePreviewFile(10);

		$this->assertSame(111, $r1['fileId']);
		$this->assertSame(222, $r2['fileId']);
		$this->assertNotSame($r1['path'], $r2['path']);
	}
}
