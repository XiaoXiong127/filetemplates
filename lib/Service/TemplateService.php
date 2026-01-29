<?php

declare(strict_types=1);

namespace OCA\FileTemplates\Service;

use OCA\FileTemplates\Db\TemplateMapper;
use OCA\FileTemplates\Db\TemplateVersionMapper;
use OCA\FileTemplates\Db\Template;
use OCA\FileTemplates\Db\TemplateVersion;
use OCP\Files\IRootFolder;
use OCP\Files\NotFoundException;
use OCP\Files\NotPermittedException;
use OCP\IUserSession;
use OCP\Files\IAppData;
use OCP\Files\File;
use Psr\Log\LoggerInterface;
use Exception;

class TemplateService {
	public function __construct(
		private TemplateMapper $templateMapper,
		private TemplateVersionMapper $versionMapper,
		private IRootFolder $rootFolder,
		private IUserSession $userSession,
		private IAppData $appData,
		private LoggerInterface $logger
	) {
	}

	public function uploadTemplate(array $fileInfo, string $name): array {
		$user = $this->userSession->getUser();
		if (!$user) {
			throw new Exception('User not logged in');
		}
		$userId = $user->getUID();

		// 1. Save to User Folder "FileTemplates"
		$userFolder = $this->rootFolder->getUserFolder($userId);
		try {
			$node = $userFolder->get('FileTemplates');
			if ($node instanceof \OCP\Files\Folder) {
				$templatesFolder = $node;
			} else {
				throw new Exception('A file named "FileTemplates" already exists. Please rename it.');
			}
		} catch (NotFoundException $e) {
			$templatesFolder = $userFolder->newFolder('FileTemplates');
		}

		$filename = $fileInfo['name'];
		
		if ($templatesFolder->nodeExists($filename)) {
			// If exists, we can append a number or just overwrite. 
			// For simplicity let's overwrite for now, or maybe create new name?
			// User might want to update.
			$fileNode = $templatesFolder->get($filename);
		} else {
			$fileNode = $templatesFolder->newFile($filename);
		}
		
		$content = file_get_contents($fileInfo['tmp_name']);
		$fileNode->putContent($content);

		// 2. Insert into DB
		$template = new Template();
		$template->setName($name);
		$template->setStatus(1);
		$template->setCreatedBy($userId);
		$template->setCreatedAt(date('Y-m-d H:i:s'));
		
		// Retry logic for sequence out of sync
		$maxRetries = 10;
		$retryCount = 0;
		while (true) {
			try {
				$template = $this->templateMapper->insert($template);
				break;
			} catch (\Exception $e) {
				$this->logger->warning('Failed to insert template (retry ' . $retryCount . '): ' . $e->getMessage());
				if (strpos($e->getMessage(), 'SQLSTATE[23505]') !== false && $retryCount < $maxRetries) {
					$retryCount++;
					continue;
				}
				throw $e;
			}
		}

		$version = new TemplateVersion();
		$version->setTemplateId($template->getId());
		$version->setFileId($fileNode->getId());
		$version->setVersionCode('v1.0');
		$version->setFileName($filename);
		$extension = pathinfo($filename, PATHINFO_EXTENSION);
		$version->setFileExt(strtoupper($extension));
		$version->setStatus(1);
		$version->setCreatedBy($userId);
		$version->setCreatedAt(date('Y-m-d H:i:s'));
		
		// Retry logic for sequence out of sync
		$retryCount = 0;
		while (true) {
			try {
				$version = $this->versionMapper->insert($version);
				break;
			} catch (\Exception $e) {
				$this->logger->warning('Failed to insert version (retry ' . $retryCount . '): ' . $e->getMessage());
				if (strpos($e->getMessage(), 'SQLSTATE[23505]') !== false && $retryCount < $maxRetries) {
					$retryCount++;
					continue;
				}
				throw $e;
			}
		}
		
		// Update Template currentVersionId
		$template->setCurrentVersionId($version->getId());
		$this->templateMapper->update($template);

		// 3. Cache to AppData
		$cacheName = $version->getId() . '_' . $version->getFileName();
		try {
			$folder = $this->appData->getFolder('templates');
		} catch (NotFoundException $e) {
			$folder = $this->appData->newFolder('templates');
		}
		
		if ($folder->nodeExists($cacheName)) {
			$cacheFile = $folder->get($cacheName);
			$cacheFile->putContent($content);
		} else {
			$cacheFile = $folder->newFile($cacheName);
			$cacheFile->putContent($content);
		}

		return [
			'id' => $template->getId(),
			'name' => $template->getName(),
			'fileId' => $fileNode->getId(),
		];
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
