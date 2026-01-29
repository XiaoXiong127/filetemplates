<?php

declare(strict_types=1);

namespace OCA\FileTemplates\Controller;

use OCA\FileTemplates\Service\TemplateService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\IRequest;

use Psr\Log\LoggerInterface;

class TemplateController extends Controller {

	public function __construct(
		string $appName,
		IRequest $request,
		private TemplateService $templateService,
		private LoggerInterface $logger
	) {
		parent::__construct($appName, $request);
	}

	#[NoAdminRequired]
	public function index(): DataResponse {
		return new DataResponse(
			$this->templateService->listTemplates()
		);
	}

	#[NoAdminRequired]
	public function upload(): DataResponse {
		$file = $this->request->getUploadedFile('file');
		$name = $this->request->getParam('name');

		if (!$file || empty($name)) {
			return new DataResponse(['error' => 'File and name are required'], 400);
		}

		try {
			return new DataResponse(
				$this->templateService->uploadTemplate($file, $name)
			);
		} catch (\Exception $e) {
			$this->logger->error('Failed to upload template: ' . $e->getMessage(), ['exception' => $e]);
			return new DataResponse(['error' => $e->getMessage()], 500);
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
		} catch (\Exception $e) {
			$this->logger->error('Failed to create file from template: ' . $e->getMessage(), ['exception' => $e]);
			return new DataResponse(['error' => $e->getMessage()], 500);
		}
	}
}
