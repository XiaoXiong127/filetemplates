<?php

declare(strict_types=1);

namespace OCA\FileTemplates\Service;

use OCA\FileTemplates\Db\TemplateMapper;
use OCA\FileTemplates\Db\TemplateVersionMapper;
use OCP\Files\IRootFolder;
use OCP\Files\NotFoundException;
use OCP\Files\NotPermittedException;
use OCP\IUserSession;
use OCP\Files\IAppData;
use OCP\Files\File;
use Exception;

class TemplateService {
	public function __construct(
		private TemplateMapper $templateMapper,
		private TemplateVersionMapper $versionMapper,
		private IRootFolder $rootFolder,
		private IUserSession $userSession,
		private IAppData $appData
	) {
	}

	public function listTemplates(): array {
		$templates = $this->templateMapper->findAllEnabled();
		$result = [];

		foreach ($templates as $tpl) {
			$version = $this->versionMapper->findCurrentByTemplate($tpl->getId());
			if (!$version) {
				continue;
			}

			$result[] = [
				'id' => $tpl->getId(),
				'name' => $tpl->getName(),
				'fileExt' => $version->getFileExt(),
				'versionCode' => $version->getVersionCode(),
			];
		}

		return $result;
	}

	public function createFromTemplate(
		int $templateId,
		string $targetDir,
		string $filename
	): array {
		$user = $this->userSession->getUser();
		if (!$user) {
			throw new Exception('User not logged in');
		}
		
		$userFolder = $this->rootFolder->getUserFolder($user->getUID());

		// 1. Get template version
		$version = $this->versionMapper->findCurrentByTemplate($templateId);
		if (!$version) {
			throw new NotFoundException('Template version not found');
		}

		// Try to get from AppData first
		$cacheName = $version->getId() . '_' . $version->getFileName();
		$templateNode = null;
		
		try {
			$folder = $this->appData->getFolder('templates');
			$templateNode = $folder->getFile($cacheName);
		} catch (NotFoundException $e) {
			// Not cached yet
		}

		// If not in AppData, try to get from user file
		if (!$templateNode) {
			$nodes = $this->rootFolder->getById($version->getFileId());
			$userNode = $nodes[0] ?? null;

			if ($userNode && $userNode instanceof File) {
				// We found it! Cache it to AppData for future use
				try {
					try {
						$folder = $this->appData->getFolder('templates');
					} catch (NotFoundException $e) {
						$folder = $this->appData->newFolder('templates');
					}
					
					$templateNode = $folder->newFile($cacheName);
					$templateNode->putContent($userNode->getContent());
				} catch (\Throwable $e) {
					// Failed to cache, but we can still use the user node for now
					$templateNode = $userNode;
				}
			}
		}

		if (!$templateNode) {
			throw new NotFoundException('Template file not found. If you are not the owner, please ask the owner to use this template once to cache it.');
		}

		// 3. Target directory
		try {
			$destDir = $userFolder->get($targetDir);
		} catch (NotFoundException $e) {
			throw new NotFoundException("Target directory '$targetDir' not found");
		}

		// 4. Copy file
		$targetPath = $destDir->getPath() . '/' . $filename;
		
		try {
			// If it's a SimpleFile (AppData), it doesn't support copy(), so we manually create file and put content
			if ($templateNode instanceof \OCP\Files\SimpleFS\ISimpleFile) {
				$newFile = $destDir->newFile($filename);
				$newFile->putContent($templateNode->getContent());
			} else {
				// Regular Node supports copy
				$newFile = $templateNode->copy($targetPath);
			}
		} catch (\Throwable $e) {
			throw new Exception("Failed to copy template: " . $e->getMessage(), 0, $e);
		}

		return [
			'fileId' => $newFile->getId(),
			'path' => $newFile->getPath(),
			'mimeType' => $newFile->getMimeType(),
			'size' => $newFile->getSize(),
		];
	}
}
