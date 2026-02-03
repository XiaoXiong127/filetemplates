<?php

declare(strict_types=1);

namespace OCA\FileTemplates\Controller;

use OCA\FileTemplates\Service\TemplateService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\Files\NotFoundException;
use OCP\Files\NotPermittedException;
use OCP\IRequest;

use Psr\Log\LoggerInterface;

class TemplateController extends Controller {

	public function __construct(
		string $appName,
		IRequest $request,
		private TemplateService $templateService,
		private LoggerInterface $logger,
	) {
		parent::__construct($appName, $request);
	}

	private function exceptionToResponse(\Throwable $e): DataResponse {
		$status = 500;

		if ($e instanceof NotFoundException) {
			$status = 404;
		} elseif ($e instanceof NotPermittedException) {
			$status = 403;
		} else {
			$code = (int)$e->getCode();
			if (in_array($code, [400, 401, 403, 404, 409], true)) {
				$status = $code;
			}
		}

		return new DataResponse(['error' => $e->getMessage()], $status);
	}

	#[NoAdminRequired]
	public function index(): DataResponse {
		try {
			return new DataResponse(
				$this->templateService->listTemplates()
			);
		} catch (\Throwable $e) {
			$this->logger->error('Failed to list templates: ' . $e->getMessage(), ['exception' => $e]);
			return $this->exceptionToResponse($e);
		}
	}

	#[NoAdminRequired]
	public function upload(): DataResponse {
		$file = $this->request->getUploadedFile('file');
		$name = $this->request->getParam('name');

		if (!$file || empty($name)) {
			return new DataResponse(['error' => 'File and name are required'], 400);
		}

		try {
			$result = $this->templateService->uploadTemplate($file, $name, (int)($this->request->getParam('parentId') ?? 0));
			return new DataResponse($result, 201);
		} catch (\Throwable $e) {
			$this->logger->error('Failed to upload template: ' . $e->getMessage(), ['exception' => $e]);
			return $this->exceptionToResponse($e);
		}
	}

	#[NoAdminRequired]
	public function getFolders(): DataResponse {
		try {
			return new DataResponse(
				$this->templateService->getFolderTree()
			);
		} catch (\Throwable $e) {
			$this->logger->error('Failed to get folders: ' . $e->getMessage(), ['exception' => $e]);
			return $this->exceptionToResponse($e);
		}
	}

	#[NoAdminRequired]
	public function createFolder(): DataResponse {
		$parentId = (int)($this->request->getParam('parentId') ?? 0);
		$name = $this->request->getParam('name');

		if (empty($name)) {
			return new DataResponse(['error' => 'Name is required'], 400);
		}

		try {
			return new DataResponse(
				$this->templateService->createFolder($parentId, $name)
			);
		} catch (\Throwable $e) {
			$this->logger->error('Failed to create folder: ' . $e->getMessage(), ['exception' => $e]);
			return $this->exceptionToResponse($e);
		}
	}

	#[NoAdminRequired]
	public function create(int $id): DataResponse {
		$params = $this->request->getParams();

		// Validate params
		$targetDir = $params['targetDir'] ?? '/';
		$filename = $params['filename'] ?? '';

		if (empty($filename)) {
			return new DataResponse(['error' => 'Filename is required'], 400);
		}

		try {
			return new DataResponse(
				$this->templateService->createFromTemplate(
					$id,
					$targetDir,
					$filename
				)
			);
		} catch (\Throwable $e) {
			$this->logger->error('Failed to create file from template: ' . $e->getMessage(), ['exception' => $e]);
			return $this->exceptionToResponse($e);
		}
	}

	#[NoAdminRequired]
	public function renameFolder(int $id): DataResponse {
		$name = $this->request->getParam('name');
		if (empty($name)) {
			return new DataResponse(['error' => 'Name is required'], 400);
		}

		try {
			return new DataResponse(
				$this->templateService->renameFolder($id, $name)
			);
		} catch (\Throwable $e) {
			$this->logger->error('Failed to rename folder: ' . $e->getMessage(), ['exception' => $e]);
			return $this->exceptionToResponse($e);
		}
	}

	#[NoAdminRequired]
	public function deleteFolder(int $id): DataResponse {
		try {
			$this->templateService->deleteFolder($id);
			return new DataResponse([]);
		} catch (\Throwable $e) {
			$this->logger->error('Failed to delete folder: ' . $e->getMessage(), ['exception' => $e]);
			return $this->exceptionToResponse($e);
		}
	}

	#[NoAdminRequired]
	public function renameTemplate(int $id): DataResponse {
		$name = $this->request->getParam('name');
		if (empty($name)) {
			return new DataResponse(['error' => 'Name is required'], 400);
		}

		try {
			return new DataResponse(
				$this->templateService->renameTemplate($id, $name)
			);
		} catch (\Throwable $e) {
			$this->logger->error('Failed to rename template: ' . $e->getMessage(), ['exception' => $e]);
			return $this->exceptionToResponse($e);
		}
	}

	#[NoAdminRequired]
	public function deleteTemplate(int $id): DataResponse {
		try {
			$this->templateService->deleteTemplate($id);
			return new DataResponse([]);
		} catch (\Throwable $e) {
			$this->logger->error('Failed to delete template: ' . $e->getMessage(), ['exception' => $e]);
			return $this->exceptionToResponse($e);
		}
	}

	#[NoAdminRequired]
	public function preview(int $id): DataResponse {
		try {
			$result = $this->templateService->preparePreviewFile($id);
			return new DataResponse($result);
		} catch (\Throwable $e) {
			$this->logger->error('Failed to prepare preview: ' . $e->getMessage(), ['exception' => $e]);
			return $this->exceptionToResponse($e);
		}
	}
}
