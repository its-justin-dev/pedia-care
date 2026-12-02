<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Core\Router;
use PediaCare\Core\Session;
use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);

// Rendered once per page even though every Pediatric Patient ID card requires it.
if (defined('PEDIA_PATIENT_INFORMATION_MODAL')) {
    return;
}
define('PEDIA_PATIENT_INFORMATION_MODAL', true);

$patientInfoRole = (string) Session::get('user_role', '');
?>
<link rel="stylesheet" href="<?= Router::url('/public/styles/features/patient/patient_information.css?v=20261020-uiux1') ?>">
<?php
$modalId = 'patientInformationModal';
$modalTitle = 'Patient Information';
$modalIcon = 'bi-person-vcard';
$modalSize = 'lg';
$modalContent = '
    <div id="patientInformationModalBody" class="pi-modal-body">
        <div id="patientInformationModalLoading" class="bk-empty" hidden>
            <i class="bi bi-hourglass-split" style="font-size: 2rem; color: #94a3b8;"></i>
            <strong>Loading patient information...</strong>
        </div>
        <div id="patientInformationModalError" class="bk-empty" hidden>
            <i class="bi bi-exclamation-triangle" style="font-size: 2rem; color: #dc2626;"></i>
            <strong id="patientInformationModalErrorMessage">Could not load patient information.</strong>
        </div>
        <div id="patientInformationModalContent" hidden></div>
    </div>
';
$modalFooter = '
    <button type="button" class="usr-btn-secondary" data-modal-close>Close</button>
';
require dirname(__DIR__, 2) . '/components/modal.php';
?>
<script>
    window.PATIENT_INFORMATION_API_URL = <?= json_encode(Router::url('/public/api/patients_api.php'), JSON_UNESCAPED_SLASHES) ?>;
    window.PATIENT_INFORMATION_ROLE = <?= json_encode($patientInfoRole, JSON_UNESCAPED_SLASHES) ?>;
</script>
<script src="<?= Router::url('/public/scripts/components/modal.js?v=20261020-modalup1') ?>"></script>
<script src="<?= Router::url('/public/scripts/features/patient/patient_information.js?v=20261020-smooth1') ?>"></script>
