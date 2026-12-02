<?php
declare(strict_types=1);

namespace PediaCare\Services;

use DateTimeImmutable;
use PDO;
use PediaCare\Core\QueueRealtime;
use PediaCare\Database\DatabaseConnection;
use PediaCare\Models\AppointmentsModel;
use PediaCare\Models\GuardiansModel;
use PediaCare\Models\PatientVitalSignsModel;
use PediaCare\Models\PatientsModel;
use PediaCare\Models\QueueModel;
use PediaCare\Models\ServicesModel;
use PediaCare\Models\SlotsModel;
use RuntimeException;

class WalkInAppointmentsService
{
    private PDO $db;
    private GuardiansModel $guardiansModel;
    private PatientsModel $patientsModel;
    private AppointmentsModel $appointmentsModel;
    private SlotsModel $slotsModel;
    private QueueModel $queueModel;
    private ServicesModel $servicesModel;
    private PatientsService $patientsService;
    private PatientVitalSignsService $vitalSignsService;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getConnection();
        $this->guardiansModel = new GuardiansModel($this->db);
        $this->patientsModel = new PatientsModel($this->db);
        $this->appointmentsModel = new AppointmentsModel($this->db);
        $this->slotsModel = new SlotsModel($this->db);
        $this->queueModel = new QueueModel($this->db);
        $this->servicesModel = new ServicesModel($this->db);
        $this->patientsService = new PatientsService($this->patientsModel, $this->guardiansModel);
        $this->vitalSignsService = new PatientVitalSignsService(new PatientVitalSignsModel($this->db));
    }

    public function create(array $input, ?array $photo): array
    {
        $temporaryPhotoPath = null;
        $finalPhotoPath = null;

        try {
            $existingPatientId = (int) ($input['existing_patient_id'] ?? 0);
            $isExistingPatient = $existingPatientId > 0;

            $vitalSigns = [
                'temperature_c'               => trim((string) ($input['temperature_c'] ?? '')),
                'pulse_rate_bpm'              => trim((string) ($input['pulse_rate_bpm'] ?? '')),
                'respiratory_rate_per_min'    => trim((string) ($input['respiratory_rate_per_min'] ?? '')),
                'systolic_bp_mmhg'            => trim((string) ($input['systolic_bp_mmhg'] ?? '')),
                'diastolic_bp_mmhg'           => trim((string) ($input['diastolic_bp_mmhg'] ?? '')),
                'oxygen_saturation_pct'       => trim((string) ($input['oxygen_saturation_pct'] ?? '')),
                'weight_kg'                   => trim((string) ($input['weight_kg'] ?? '')),
                'height_cm'                   => trim((string) ($input['height_cm'] ?? '')),
                'head_circumference_cm'       => trim((string) ($input['head_circumference_cm'] ?? '')),
                'notes'                       => trim((string) ($input['vital_notes'] ?? '')),
            ];
            if (count(array_filter(
                array_slice($vitalSigns, 0, 9),
                static fn (string $value): bool => $value !== ''
            )) === 0) {
                throw new RuntimeException('Enter at least one vital-sign measurement before reviewing the appointment.');
            }

            $serviceId    = (int) ($input['service_id'] ?? 0);
            $slotId       = (int) ($input['slot_id'] ?? 0);
            $selectedDate = trim((string) ($input['appointment_date'] ?? ''));
            $remarks      = trim((string) ($input['remarks'] ?? ''));

            if ($serviceId <= 0 || $slotId <= 0 || $selectedDate === '') {
                throw new RuntimeException('Select a service, appointment date, and available time slot.');
            }
            if (strlen($remarks) > 255) {
                throw new RuntimeException('Visit remarks must be 255 characters or fewer.');
            }
            $dateValue = DateTimeImmutable::createFromFormat('!Y-m-d', $selectedDate);
            if (!$dateValue || $dateValue->format('Y-m-d') !== $selectedDate || $dateValue < new DateTimeImmutable('today')) {
                throw new RuntimeException('Select a valid appointment date that is not in the past.');
            }

            $service = $this->servicesModel->findById($serviceId);
            if (!$service) {
                throw new RuntimeException('The selected service is no longer available.');
            }
            $serviceDoctorId = (int) ($service['pediatrician_id'] ?? $service['doctor_id'] ?? 0);
            if ($serviceDoctorId <= 0) {
                throw new RuntimeException('The selected service has no assigned pediatrician.');
            }

            if ($isExistingPatient) {
                $existingPatient = $this->patientsModel->findById($existingPatientId);
                if (!$existingPatient) {
                    throw new RuntimeException('The selected patient no longer exists. Please create a new record.');
                }
                $patientId = $existingPatientId;

                $temporaryPhotoPath = $this->patientsService->handlePhotoUpload($photo);
                if ($temporaryPhotoPath !== null) {
                    $finalPhotoPath = $this->patientsService->finalizeWalkInPatientPhoto($temporaryPhotoPath, $patientId);
                }

                $this->db->beginTransaction();

                $slot = $this->slotsModel->findForBookingLocked($slotId);
                $slotDoctorId = (int) ($slot['pediatrician_id'] ?? 0);
                $slotDate     = (string) ($slot['calendar_date'] ?? '');
                if (!$slot || (int) ($slot['is_open'] ?? 0) !== 1) {
                    throw new RuntimeException('The clinic is closed on the selected date.');
                }
                if ($slotDoctorId !== $serviceDoctorId) {
                    throw new RuntimeException('The selected time slot does not belong to this service.');
                }
                if ($slotDate !== $selectedDate) {
                    throw new RuntimeException('The selected time slot does not match the selected date. Please choose it again.');
                }
                if (($slot['status'] ?? '') !== 'Available' || (int) ($slot['active_appointments'] ?? 0) > 0) {
                    throw new RuntimeException('That time slot has just been taken. Choose another available slot.');
                }
                if (strtotime($slotDate . ' ' . (string) $slot['start_time']) < time()) {
                    throw new RuntimeException('That time slot has already passed. Choose another slot.');
                }

                $patient     = $this->normalizePatient($input);
                $guardian    = $this->normalizeGuardian($input);

                $this->patientsModel->update($patientId, $patient);

                $guardianId = $this->guardiansModel->findIdByExactMatch(
                    $guardian['first_name'],
                    $guardian['last_name'],
                    $guardian['relationship'],
                    $guardian['contact_number']
                );
                if ($guardianId === null) {
                    $guardianId = $this->guardiansModel->create($guardian);
                }
                if ((int) ($existingPatient['guardian_id'] ?? 0) !== $guardianId) {
                    $this->patientsModel->update($patientId, ['guardian_id' => $guardianId]);
                }

            } else {
                $patient    = $this->normalizePatient($input);
                $guardian   = $this->normalizeGuardian($input);

                $temporaryPhotoPath = $this->patientsService->handlePhotoUpload($photo);
                if ($temporaryPhotoPath === null) {
                    throw new RuntimeException('Patient photo is required. Please upload a clear photo.');
                }

                $this->db->beginTransaction();

                $slot = $this->slotsModel->findForBookingLocked($slotId);
                $slotDoctorId = (int) ($slot['pediatrician_id'] ?? 0);
                $slotDate     = (string) ($slot['calendar_date'] ?? '');
                if (!$slot || (int) ($slot['is_open'] ?? 0) !== 1) {
                    throw new RuntimeException('The clinic is closed on the selected date.');
                }
                if ($slotDoctorId !== $serviceDoctorId) {
                    throw new RuntimeException('The selected time slot does not belong to this service.');
                }
                if ($slotDate !== $selectedDate) {
                    throw new RuntimeException('The selected time slot does not match the selected date. Please choose it again.');
                }
                if (($slot['status'] ?? '') !== 'Available' || (int) ($slot['active_appointments'] ?? 0) > 0) {
                    throw new RuntimeException('That time slot has just been taken. Choose another available slot.');
                }
                if (strtotime($slotDate . ' ' . (string) $slot['start_time']) < time()) {
                    throw new RuntimeException('That time slot has already passed. Choose another slot.');
                }

                $guardianId = $this->guardiansModel->findIdByExactMatch(
                    $guardian['first_name'],
                    $guardian['last_name'],
                    $guardian['relationship'],
                    $guardian['contact_number']
                );
                if ($guardianId === null) {
                    $guardianId = $this->guardiansModel->create($guardian);
                }

                if ($this->patientsModel->isDuplicate(
                    $patient['first_name'],
                    $patient['last_name'],
                    $patient['birth_date'],
                    $guardianId
                )) {
                    throw new RuntimeException('A patient with the same name, birth date, and guardian already exists.');
                }

                $patient['guardian_id'] = $guardianId;
                $patient['photo']       = $temporaryPhotoPath;
                $patientId              = $this->patientsModel->create($patient);
                $finalPhotoPath         = $this->patientsService->finalizeWalkInPatientPhoto($temporaryPhotoPath, $patientId);
            }

            $appointmentId = $this->appointmentsModel->create([
                'patient_id'   => $patientId,
                'slot_id'      => $slotId,
                'service_id'   => $serviceId,
                'booking_type' => 'Walk-in',
                'status'       => 'Arrived',
                'remarks'      => $remarks !== '' ? $remarks : 'Walk-in registered at reception.',
            ]);
            $encounterId = (new WellChildEncounterService())->ensureDraftEncounter($appointmentId);
            $this->vitalSignsService->record($encounterId, [
                'temperature_c'             => $vitalSigns['temperature_c'],
                'pulse_rate_bpm'            => $vitalSigns['pulse_rate_bpm'],
                'respiratory_rate_per_min'  => $vitalSigns['respiratory_rate_per_min'],
                'systolic_bp_mmhg'          => $vitalSigns['systolic_bp_mmhg'],
                'diastolic_bp_mmhg'         => $vitalSigns['diastolic_bp_mmhg'],
                'oxygen_saturation_pct'     => $vitalSigns['oxygen_saturation_pct'],
                'weight_kg'                 => $vitalSigns['weight_kg'],
                'height_cm'                 => $vitalSigns['height_cm'],
                'head_circumference_cm'     => $vitalSigns['head_circumference_cm'],
                'notes'                     => $vitalSigns['notes'],
            ]);
            if (!$this->slotsModel->updateStatus($slotId, 'Booked_WalkIn')) {
                throw new RuntimeException('The selected time slot could not be reserved.');
            }

            $calendarId      = (int) ($slot['calendar_id'] ?? 0);
            $queueAllocation = $this->queueModel->reserveDoctorQueueNumberForSlot($serviceDoctorId, $calendarId, $slotId);
            $this->queueModel->create(
                $appointmentId,
                $queueAllocation['queue_number'],
                $queueAllocation['doctor_queue_id']
            );

            $this->db->commit();
            try {
                QueueRealtime::publishQueueChanged();
            } catch (\Throwable $e) {
                error_log('Walk-in appointment was saved, but queue refresh notification failed: ' . $e->getMessage());
            }

            return [
                'success'          => true,
                'patient_id'       => $patientId,
                'appointment_id'   => $appointmentId,
                'queue_number'     => $queueAllocation['queue_number'],
                'appointment_date' => $slotDate,
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            foreach (array_unique(array_filter([$temporaryPhotoPath, $finalPhotoPath])) as $uploadedPath) {
                $fullPath = dirname(__DIR__) . DIRECTORY_SEPARATOR
                    . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, (string) $uploadedPath);
                if (is_file($fullPath)) {
                    @unlink($fullPath);
                }
            }
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    private function normalizePatient(array $input): array
    {
        $firstName = trim((string) ($input['first_name'] ?? ''));
        $middleName = trim((string) ($input['middle_name'] ?? ''));
        $lastName = trim((string) ($input['last_name'] ?? ''));
        $birthDate = trim((string) ($input['birth_date'] ?? ''));
        $sex = trim((string) ($input['sex'] ?? ''));
        $bloodType = trim((string) ($input['blood_type'] ?? 'Unknown'));
        $birthTime = trim((string) ($input['birth_time'] ?? ''));
        $contactNumber = trim((string) ($input['contact_number'] ?? ''));
        $philhealthNo = trim((string) ($input['philhealth_no'] ?? ''));
        $address = trim((string) ($input['address'] ?? ''));

        if ($firstName === '' || $lastName === '' || $birthDate === '' || !in_array($sex, ['Male', 'Female'], true)) {
            throw new RuntimeException('Child first name, last name, birth date, and biological sex are required.');
        }
        if ($address === '') {
            throw new RuntimeException('Residential address is required.');
        }
        foreach (['first name' => $firstName, 'middle name' => $middleName, 'last name' => $lastName] as $label => $value) {
            if (strlen($value) > 50) {
                throw new RuntimeException(ucfirst($label) . ' must be 50 characters or fewer.');
            }
        }
        $birthDateValue = DateTimeImmutable::createFromFormat('!Y-m-d', $birthDate);
        if (!$birthDateValue || $birthDateValue->format('Y-m-d') !== $birthDate || $birthDateValue > new DateTimeImmutable('today')) {
            throw new RuntimeException('Enter a valid child date of birth.');
        }
        if (!in_array($bloodType, ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-', 'Unknown'], true)) {
            throw new RuntimeException('Select a valid blood type.');
        }
        if ($birthTime !== '' && !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/', $birthTime)) {
            throw new RuntimeException('Enter a valid time of birth.');
        }
        foreach (['patient contact' => $contactNumber, 'PhilHealth number' => $philhealthNo] as $label => $value) {
            $maximum = $label === 'PhilHealth number' ? 20 : 11;
            if (strlen($value) > $maximum || ($label === 'patient contact' && $value !== '' && !preg_match('/^\d{11}$/', $value))) {
                throw new RuntimeException('Check the child ' . $label . ' field.');
            }
        }
        if (strlen($address) > 255) {
            throw new RuntimeException('Child address must be 255 characters or fewer.');
        }

        return [
            'first_name' => $firstName,
            'middle_name' => $middleName !== '' ? $middleName : null,
            'last_name' => $lastName,
            'birth_date' => $birthDate,
            'birth_time' => $birthTime !== '' ? $birthTime : null,
            'sex' => $sex,
            'blood_type' => $bloodType,
            'address' => $address !== '' ? $address : null,
            'contact_number' => $contactNumber !== '' ? $contactNumber : null,
            'philhealth_no' => $philhealthNo !== '' ? $philhealthNo : null,
        ];
    }

    private function normalizeGuardian(array $input): array
    {
        $firstName = trim((string) ($input['guardian_first_name'] ?? ''));
        $middleName = trim((string) ($input['guardian_middle_name'] ?? ''));
        $lastName = trim((string) ($input['guardian_last_name'] ?? ''));
        $relationship = trim((string) ($input['guardian_relationship'] ?? ''));
        $contact = trim((string) ($input['guardian_contact'] ?? ''));
        $email = trim((string) ($input['guardian_email'] ?? ''));
        $address = trim((string) ($input['guardian_address'] ?? ''));

        if ($firstName === '' || $lastName === '' || $relationship === '' || !preg_match('/^\d{11}$/', $contact)) {
            throw new RuntimeException('Guardian first name, last name, relationship, and an 11-digit contact number are required.');
        }
        if (strlen($firstName) > 50 || strlen($middleName) > 50 || strlen($lastName) > 50 || strlen($relationship) > 30) {
            throw new RuntimeException('Check the guardian name or relationship fields.');
        }

        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('Please provide a valid guardian email address.');
        }

        return [
            'first_name' => $firstName,
            'middle_name' => $middleName !== '' ? $middleName : null,
            'last_name' => $lastName,
            'relationship' => $relationship,
            'contact_number' => $contact,
            'email' => $email !== '' ? $email : null,
            'address' => $address !== '' ? $address : null,
        ];
    }
}
