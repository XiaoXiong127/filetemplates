<?php

declare(strict_types=1);

namespace OCA\FileTemplates\Service;

use Exception;
use OCA\FileTemplates\Db\Template;
use OCA\FileTemplates\Db\TemplateMapper;
use OCA\FileTemplates\Db\TemplateVersion;
use OCA\FileTemplates\Db\TemplateVersionMapper;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\MultipleObjectsReturnedException;
use OCP\Files\File;
use OCP\Files\IAppData;
use OCP\Files\Folder;
use OCP\Files\IRootFolder;
use OCP\Files\NotFoundException;
use OCP\IUserManager;
use OCP\IUserSession;
use Psr\Log\LoggerInterface;

class TemplateService {
	public function __construct(
		private TemplateMapper $templateMapper,
		private TemplateVersionMapper $versionMapper,
		private IRootFolder $rootFolder,
		private IUserSession $userSession,
		private IUserManager $userManager,
		private IAppData $appData,
		private LoggerInterface $logger,
	) {
	}

	public function createFolder(int $parentId, string $name): array {
		$user = $this->userSession->getUser();
		if (!$user) {
			throw new Exception('User not logged in');
		}

		if (empty($name)) {
			throw new Exception('Folder name cannot be empty');
		}

		// Get parent folder
		if ($parentId === 0) {
			// Root "FileTemplates"
			$userFolder = $this->rootFolder->getUserFolder($user->getUID());
			try {
				$parent = $userFolder->get('FileTemplates');
			} catch (NotFoundException $e) {
				// Create root if not exists
				$parent = $userFolder->newFolder('FileTemplates');
			}
		} else {
			// Subfolder
			$nodes = $this->rootFolder->getById($parentId);
			if (empty($nodes)) {
				throw new NotFoundException('Parent folder not found');
			}
			$parent = $nodes[0];
			if (!$parent instanceof \OCP\Files\Folder) {
				throw new Exception('Parent node is not a folder');
			}
		}

		if ($parent->nodeExists($name)) {
			throw new Exception('Folder already exists');
		}

		$folder = $parent->newFolder($name);

		return [
			'id' => $folder->getId(),
			'name' => $folder->getName(),
			'parentId' => $parentId,
			'path' => $folder->getPath()
		];
	}

	public function getFolderTree(): array {
		$user = $this->userSession->getUser();
		if (!$user) {
			return [];
		}

		$userFolder = $this->rootFolder->getUserFolder($user->getUID());
		try {
			$root = $userFolder->get('FileTemplates');
		} catch (NotFoundException $e) {
			return [];
		}

		return $this->buildTree($root);
	}

	private function buildTree(\OCP\Files\Node $node): array {
		if (!$node instanceof \OCP\Files\Folder) {
			return [];
		}

		$children = $node->getDirectoryListing();
		$tree = [];

		foreach ($children as $child) {
			if ($child instanceof \OCP\Files\Folder) {
				$tree[] = [
					'id' => $child->getId(),
					'label' => $child->getName(),
					'children' => $this->buildTree($child)
				];
			}
		}

		return $tree;
	}

	public function uploadTemplate(array $fileInfo, string $name, int $parentId = 0): array {
		$user = $this->userSession->getUser();
		if (!$user) {
			throw new Exception('User not logged in', 401);
		}
		$userId = $user->getUID();

		$tmpName = (string)($fileInfo['tmp_name'] ?? '');
		$originalName = (string)($fileInfo['name'] ?? '');
		$uploadError = (int)($fileInfo['error'] ?? UPLOAD_ERR_OK);

		if ($tmpName === '' || $originalName === '') {
			throw new Exception('Invalid upload payload', 400);
		}
		if ($uploadError !== UPLOAD_ERR_OK) {
			throw new Exception('Upload failed', 400);
		}
		if ($name === '') {
			throw new Exception('Name is required', 400);
		}

		$extension = pathinfo($originalName, PATHINFO_EXTENSION);
		$cleanBaseName = trim(preg_replace('/[\\\\\\/\\x00-\\x1F\\x7F]/u', '_', $name));
		if ($cleanBaseName === '') {
			throw new Exception('Invalid template name', 400);
		}
		$filename = $cleanBaseName . ($extension ? '.' . $extension : '');

		$fileNode = null;
		$template = null;
		$version = null;
		$content = null;

		try {
			$userFolder = $this->rootFolder->getUserFolder($userId);
			if ($parentId === 0) {
				try {
					$node = $userFolder->get('FileTemplates');
					if ($node instanceof \OCP\Files\Folder) {
						$templatesFolder = $node;
					} else {
						throw new Exception('A file named "FileTemplates" already exists. Please rename it.', 409);
					}
				} catch (NotFoundException $e) {
					$templatesFolder = $userFolder->newFolder('FileTemplates');
				}
			} else {
				$nodes = $this->rootFolder->getById($parentId);
				if (empty($nodes)) {
					throw new NotFoundException('Parent folder not found');
				}
				$templatesFolder = $nodes[0];
				if (!$templatesFolder instanceof \OCP\Files\Folder) {
					throw new Exception('Parent node is not a folder', 400);
				}
			}

			if ($templatesFolder->nodeExists($filename)) {
				throw new Exception('Template file already exists, please rename and upload again', 409);
			}

			$fileNode = $templatesFolder->newFile($filename);

			$content = file_get_contents($tmpName);
			if ($content === false) {
				throw new Exception('Failed to read uploaded file', 500);
			}
			$fileNode->putContent($content);

			$template = new Template();
			$template->setName($name);
			$template->setStatus(1);
			$template->setCreatedBy($userId);
			$template->setCreatedAt(date('Y-m-d H:i:s'));

			$maxRetries = 3;
			$retryCount = 0;
			while (true) {
				try {
					$template = $this->templateMapper->insert($template);
					break;
				} catch (\Throwable $e) {
					$this->logger->warning('Failed to insert template (retry ' . $retryCount . '): ' . $e->getMessage());
					if ($retryCount < $maxRetries) {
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
			$version->setFileExt(strtoupper($extension));
			$version->setStatus(1);
			$version->setCreatedBy($userId);
			$version->setCreatedAt(date('Y-m-d H:i:s'));

			$retryCount = 0;
			while (true) {
				try {
					$version = $this->versionMapper->insert($version);
					break;
				} catch (\Throwable $e) {
					$this->logger->warning('Failed to insert version (retry ' . $retryCount . '): ' . $e->getMessage());
					if ($retryCount < $maxRetries) {
						$retryCount++;
						continue;
					}
					throw $e;
				}
			}

			try {
				$template->setCurrentVersionId($version->getId());
				$this->templateMapper->update($template);
			} catch (\Throwable $e) {
				$this->logger->warning('Failed to update currentVersionId: ' . $e->getMessage(), ['templateId' => $template->getId()]);
			}

			$cacheName = $version->getId() . '_' . $version->getFileName();
			$cached = false;
			$cacheError = null;

			try {
				try {
					$cacheFolder = $this->appData->getFolder('templates');
				} catch (NotFoundException $e) {
					$cacheFolder = $this->appData->newFolder('templates');
				}

				if ($cacheFolder->fileExists($cacheName)) {
					$cacheFile = $cacheFolder->getFile($cacheName);
					$cacheFile->putContent($content);
				} else {
					$cacheFolder->newFile($cacheName, $content);
				}

				$meta = [
					'templateId' => $template->getId(),
					'versionId' => $version->getId(),
					'fileId' => $fileNode->getId(),
					'fileName' => $version->getFileName(),
					'fileExt' => $version->getFileExt(),
					'originalName' => $originalName,
					'uploadedAt' => time(),
					'uploadedBy' => $userId,
					'parentId' => $parentId,
				];
				$metaJson = json_encode($meta, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
				$metaName = $cacheName . '.meta.json';
				if ($cacheFolder->fileExists($metaName)) {
					$metaFile = $cacheFolder->getFile($metaName);
					$metaFile->putContent($metaJson);
				} else {
					$cacheFolder->newFile($metaName, $metaJson);
				}

				$cached = true;
			} catch (\Throwable $e) {
				$cacheError = $e->getMessage();
				$this->logger->warning('Failed to cache uploaded template to AppData: ' . $cacheError, [
					'templateId' => $template->getId(),
					'versionId' => $version->getId(),
				]);
			}

			return [
				'id' => $template->getId(),
				'name' => $template->getName(),
				'fileId' => $fileNode->getId(),
				'versionId' => $version->getId(),
				'parentId' => $parentId,
				'cached' => $cached,
				'cacheError' => $cacheError,
			];
		} catch (\Throwable $e) {
			if ($version && $version->getId() !== null) {
				try {
					$this->versionMapper->delete($version);
				} catch (\Throwable $deleteError) {
					$this->logger->warning('Failed to rollback template version: ' . $deleteError->getMessage());
				}
			}
			if ($template && $template->getId() !== null) {
				try {
					$this->templateMapper->delete($template);
				} catch (\Throwable $deleteError) {
					$this->logger->warning('Failed to rollback template: ' . $deleteError->getMessage());
				}
			}
			if ($fileNode) {
				try {
					$fileNode->delete();
				} catch (\Throwable $deleteError) {
					$this->logger->warning('Failed to rollback template file: ' . $deleteError->getMessage());
				}
			}
			throw $e;
		}
	}

	public function renameFolder(int $id, string $newName): array {
		$user = $this->userSession->getUser();
		if (!$user) {
			throw new Exception('User not logged in');
		}

		$nodes = $this->rootFolder->getById($id);
		if (empty($nodes)) {
			throw new NotFoundException('Folder not found');
		}
		$folder = $nodes[0];

		if (!$folder instanceof \OCP\Files\Folder) {
			throw new Exception('Not a folder');
		}

		if (empty($newName)) {
			throw new Exception('Name cannot be empty');
		}

		// Check if name exists in parent
		$parent = $folder->getParent();
		if ($parent->nodeExists($newName)) {
			throw new Exception('Folder with this name already exists');
		}

		$newPath = $parent->getPath() . '/' . $newName;
		$folder->move($newPath);

		return [
			'id' => $folder->getId(),
			'name' => $folder->getName()
		];
	}

	public function deleteFolder(int $id): void {
		$user = $this->userSession->getUser();
		if (!$user) {
			throw new Exception('User not logged in');
		}

		$nodes = $this->rootFolder->getById($id);
		if (empty($nodes)) {
			throw new NotFoundException('Folder not found');
		}
		$folder = $nodes[0];

		if (!$folder instanceof \OCP\Files\Folder) {
			throw new Exception('Not a folder');
		}

		$folder->delete();
	}

	public function renameTemplate(int $id, string $newName): array {
		$template = $this->requireTemplate($id);
		$template->setName($newName);
		$this->templateMapper->update($template);

		// Also try to rename the underlying file if possible
		try {
			$version = $this->resolveTemplateVersion($template);
			if (!$version) {
				return [
					'id' => $template->getId(),
					'name' => $template->getName()
				];
			}

			$nodes = $this->rootFolder->getById($version->getFileId());
			if (empty($nodes)) {
				return [
					'id' => $template->getId(),
					'name' => $template->getName()
				];
			}

			$file = $nodes[0];
			$ext = pathinfo($file->getName(), PATHINFO_EXTENSION);
			$newFileName = $newName . ($ext ? '.' . $ext : '');

			$parent = $file->getParent();
			if (!$parent->nodeExists($newFileName)) {
				$newPath = $parent->getPath() . '/' . $newFileName;
				$file->move($newPath);

				$version->setFileName($newFileName);
				$this->versionMapper->update($version);
			}
		} catch (\Throwable $e) {
			// Ignore file rename errors, DB update is primary
			$this->logger->warning('Failed to rename template file: ' . $e->getMessage());
		}

		return [
			'id' => $template->getId(),
			'name' => $template->getName()
		];
	}

	public function deleteTemplate(int $id): void {
		$template = $this->requireTemplate($id);

		// Delete file
		try {
			$version = $this->resolveTemplateVersion($template);
			if ($version) {
				$nodes = $this->rootFolder->getById($version->getFileId());
				if (!empty($nodes)) {
					$nodes[0]->delete();
				}
			}
		} catch (\Throwable $e) {
			$this->logger->warning('Failed to delete template file: ' . $e->getMessage());
		}

		$this->templateMapper->delete($template);
	}

	private function requireTemplate(int $id): Template {
		try {
			return $this->templateMapper->find($id);
		} catch (DoesNotExistException $e) {
			throw new NotFoundException('Template not found');
		} catch (MultipleObjectsReturnedException $e) {
			throw new Exception('Template data is inconsistent', 500);
		}
	}

	private function resolveTemplateVersion(Template $template): ?TemplateVersion {
		$currentVersionId = $template->getCurrentVersionId();
		if (is_int($currentVersionId) && $currentVersionId > 0) {
			try {
				return $this->versionMapper->find($currentVersionId);
			} catch (DoesNotExistException | MultipleObjectsReturnedException $e) {
				return $this->versionMapper->findCurrentByTemplate($template->getId());
			}
		}

		return $this->versionMapper->findCurrentByTemplate($template->getId());
	}

	public function listTemplates(): array {
		$user = $this->userSession->getUser();
		$userId = $user ? $user->getUID() : null;
		$this->logger->info('Listing templates', ['userId' => $userId]);
		$templates = $this->templateMapper->findAllEnabled();
		$result = [];

		foreach ($templates as $tpl) {
			$version = $this->versionMapper->findCurrentByTemplate($tpl->getId());
			if (!$version) {
				$this->logger->warning('Template has no current version', ['templateId' => $tpl->getId()]);
				continue;
			}

			$size = 0;
			$parentId = 0;

			// Try AppData first for size (if cached)
			// But we really care about the user file location for folder structure
			// If not cached, we rely on user file.

			// 1. Get User File Node to determine parentId
			try {
				$nodes = $this->rootFolder->getById($version->getFileId());
				if (!empty($nodes)) {
					$node = $nodes[0];
					$size = $node->getSize();

					// Determine parent ID relative to "FileTemplates" root
					// But wait, the frontend needs the folder ID (Nextcloud fileid)
					// So we just return the parent folder's fileid.
					$parent = $node->getParent();
					if ($parent && $parent->getName() !== 'FileTemplates') {
						$parentId = $parent->getId();
					} else {
						// If parent is FileTemplates, parentId is 0 (root of our view) or we can use the actual ID.
						// The frontend tree uses folder IDs.
						// "FileTemplates" root ID is needed?
						// Let's stick to: if parent is FileTemplates, parentId = 0.
						// Wait, if I create a folder in FileTemplates, it has an ID.
						// If I upload to root, parent is FileTemplates.
						// My getFolderTree returns children of FileTemplates.
						// So if file is in FileTemplates directly, parentId should be 0 (or null) to indicate root.
						$parentId = ($parent->getName() === 'FileTemplates') ? 0 : $parent->getId();
					}
				} else {
					// Fallback to AppData for size if user file missing?
					// But we lose folder info.
					try {
						$cacheName = $version->getId() . '_' . $version->getFileName();
						$folder = $this->appData->getFolder('templates');
						$node = $folder->getFile($cacheName);
						$size = $node->getSize();
					} catch (NotFoundException $e) {
						// ignore
					}
				}
			} catch (\Exception $e) {
				$this->logger->warning('Failed to resolve template file info', [
					'templateId' => $tpl->getId(),
					'versionId' => $version->getId(),
					'error' => $e->getMessage()
				]);
			}

			$creator = $tpl->getCreatedBy();
			$displayName = $creator;
			if ($creator) {
				try {
					if ($this->userManager->userExists($creator)) {
						$user = $this->userManager->get($creator);
						if ($user) {
							$displayName = $user->getDisplayName();
						}
					}
				} catch (\Exception $e) {
					$this->logger->warning('Failed to resolve template creator display name', [
						'templateId' => $tpl->getId(),
						'creator' => $creator,
						'error' => $e->getMessage()
					]);
				}
			}

			$result[] = [
				'id' => $tpl->getId(),
				'name' => $tpl->getName(),
				'fileId' => $version->getFileId(),
				'fileExt' => $version->getFileExt(),
				'versionCode' => $version->getVersionCode(),
				'size' => $size,
				'updatedAt' => $version->getCreatedAt(), // datetime string from DB
				'user' => $displayName,
				'parentId' => $parentId
			];
		}

		return $result;
	}

	public function createFromTemplate(
		int $templateId,
		string $targetDir,
		string $filename,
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

					$nodeContent = $userNode->getContent();
					if ($folder->fileExists($cacheName)) {
						$templateNode = $folder->getFile($cacheName);
						$templateNode->putContent($nodeContent);
					} else {
						$templateNode = $folder->newFile($cacheName, $nodeContent);
					}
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
			throw new Exception('Failed to copy template: ' . $e->getMessage(), 0, $e);
		}

		return [
			'fileId' => $newFile->getId(),
			'path' => $newFile->getPath(),
			'mimeType' => $newFile->getMimeType(),
			'size' => $newFile->getSize(),
		];
	}

	public function preparePreviewFile(int $templateId): array {
		$user = $this->userSession->getUser();
		if (!$user) {
			throw new Exception('User not logged in');
		}

		$version = $this->versionMapper->findCurrentByTemplate($templateId);
		if (!$version) {
			throw new NotFoundException('Template version not found');
		}

		$cacheName = $version->getId() . '_' . $version->getFileName();
		$cachedFile = null;

		try {
			$cacheFolder = $this->appData->getFolder('templates');
			$cachedFile = $cacheFolder->getFile($cacheName);
		} catch (NotFoundException $e) {
			$cachedFile = null;
		}

		if (!$cachedFile) {
			$nodes = $this->rootFolder->getById($version->getFileId());
			$sourceNode = $nodes[0] ?? null;
			if (!$sourceNode instanceof File) {
				throw new NotFoundException('Template cache not found');
			}

			$sourceContent = $sourceNode->getContent();
			try {
				try {
					$cacheFolder = $this->appData->getFolder('templates');
				} catch (NotFoundException $e) {
					$cacheFolder = $this->appData->newFolder('templates');
				}

				if ($cacheFolder->fileExists($cacheName)) {
					$cachedFile = $cacheFolder->getFile($cacheName);
					$cachedFile->putContent($sourceContent);
				} else {
					$cachedFile = $cacheFolder->newFile($cacheName, $sourceContent);
				}
			} catch (\Throwable $e) {
				$this->logger->warning('Failed to backfill template cache for preview: ' . $e->getMessage(), [
					'templateId' => $templateId,
					'versionId' => $version->getId(),
				]);
			}
		}

		if (!$cachedFile) {
			throw new NotFoundException('Template file not available for preview');
		}

		$userFolder = $this->rootFolder->getUserFolder($user->getUID());
		$templatesRoot = $this->getOrCreateFolder($userFolder, 'FileTemplates');
		$previewFolder = $this->getOrCreateFolder($templatesRoot, '.preview');

		$previewFileName = $this->sanitizeFileName($templateId . '_' . $version->getId() . '_' . $version->getFileName());

		if ($previewFolder->nodeExists($previewFileName)) {
			$existing = $previewFolder->get($previewFileName);
			if ($existing instanceof File) {
				return [
					'fileId' => $existing->getId(),
					'path' => $existing->getPath(),
				];
			}
		}

		$previewFile = null;
		try {
			$previewFile = $previewFolder->newFile($previewFileName);
			$previewFile->putContent($cachedFile->getContent());
		} catch (\Throwable $e) {
			try {
				$existing = $previewFolder->get($previewFileName);
				if ($existing instanceof File) {
					$previewFile = $existing;
				}
			} catch (\Throwable $ignored) {
			}

			if (!$previewFile) {
				throw new Exception('Failed to prepare preview file: ' . $e->getMessage(), 0, $e);
			}
		}

		return [
			'fileId' => $previewFile->getId(),
			'path' => $previewFile->getPath(),
		];
	}

	private function getOrCreateFolder(Folder $parent, string $name): Folder {
		try {
			$node = $parent->get($name);
			if ($node instanceof Folder) {
				return $node;
			}
			throw new Exception('Expected folder but found non-folder node');
		} catch (NotFoundException $e) {
			return $parent->newFolder($name);
		}
	}

	private function sanitizeFileName(string $name): string {
		$clean = trim((string)preg_replace('/[\\\\\\/\\x00-\\x1F\\x7F]/u', '_', $name));
		return $clean !== '' ? $clean : 'preview';
	}
}
