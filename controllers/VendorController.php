<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/VendorService.php';

/**
 * Vendor registration and list
 */
class VendorController
{
    private VendorService $vendorService;

    public function __construct()
    {
        $this->vendorService = new VendorService(getDb());
    }

    public function register(): void
    {
        $regions = $this->vendorService->getAllRegions();
        $flashMessage = $_SESSION['flash_message'] ?? null;
        $flashType = $_SESSION['flash_type'] ?? 'info';
        unset($_SESSION['flash_message'], $_SESSION['flash_type']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim($_POST['name'] ?? '');
            $code = trim($_POST['code'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $regionId = (int) ($_POST['region_id'] ?? 0);
            $errors = [];
            if ($name === '') $errors[] = 'Name is required.';
            if ($code === '') $errors[] = 'Code is required.';
            if ($email === '') $errors[] = 'Email is required.';
            if ($regionId < 1) $errors[] = 'Please select a region.';
            if ($this->vendorService->codeExists($code)) $errors[] = 'Vendor code already exists.';

            if (!empty($errors)) {
                $content = $this->renderForm($regions, $errors, $_POST);
                $this->outputPage('Vendor Registration', 'vendor', $content, null, null);
                return;
            }
            try {
                $this->vendorService->register($name, $code, $email, $regionId);
                $_SESSION['flash_message'] = "Vendor \"$name\" registered successfully.";
                $_SESSION['flash_type'] = 'success';
                header('Location: ' . $this->baseUrl() . '?page=vendor.register');
                exit;
            } catch (Throwable $e) {
                $content = $this->renderForm($regions, ['Registration failed: ' . $e->getMessage()], $_POST);
                $this->outputPage('Vendor Registration', 'vendor', $content, null, null);
                return;
            }
        }

        $content = $this->renderForm($regions, [], []);
        $this->outputPage('Vendor Registration', 'vendor', $content, $flashMessage, $flashType);
    }

    private function renderForm(array $regions, array $errors, array $post): string
    {
        ob_start();
        include __DIR__ . '/../views/vendors/register.php';
        return ob_get_clean();
    }

    private function outputPage(string $title, string $current, string $content, ?string $flashMessage, ?string $flashType): void
    {
        $pageTitle = $title;
        $currentPage = $current;
        $baseUrl = $this->baseUrl();
        $flashMessage = $flashMessage ?? null;
        $flashType = $flashType ?? 'info';
        include __DIR__ . '/../views/layout.php';
    }

    private function baseUrl(): string
    {
        $script = $_SERVER['SCRIPT_NAME'] ?? '';
        return rtrim(dirname($script), '/');
    }
}
