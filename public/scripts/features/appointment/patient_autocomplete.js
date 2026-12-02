(function () {
    'use strict';

    function initPatientAutocomplete() {
        const firstNameInput = document.getElementById('walkInFirstName');
        const middleNameInput = document.getElementById('walkInMiddleName');
        const lastNameInput = document.getElementById('walkInLastName');
        const birthDateInput = document.getElementById('walkInBirthDate');
        const birthTimeInput = document.getElementById('walkInBirthTime');
        const sexSelect = document.getElementById('walkInSex');
        const bloodTypeSelect = document.getElementById('walkInBloodType');
        const contactInput = document.getElementById('walkInContact');
        const philhealthInput = document.getElementById('walkInPhilhealth');
        const addressInput = document.getElementById('walkInAddress');
        const appointmentApiUrl = window.APPOINTMENT_API_URL || '/api/appointments';
        
        const guardianFirstInput = document.getElementById('walkInGuardianFirst');
        const guardianMiddleInput = document.getElementById('walkInGuardianMiddle');
        const guardianLastInput = document.getElementById('walkInGuardianLast');
        const guardianRelationshipSelect = document.getElementById('walkInGuardianRelationship');
        const guardianContactInput = document.getElementById('walkInGuardianContact');

        if (!firstNameInput) return;

        let searchTimeout = null;
        let autocompleteDropdown = null;
        let selectedPatientIndex = -1;
        let currentResults = [];
        
        const searchableFields = [
            firstNameInput, 
            middleNameInput, 
            lastNameInput,
            contactInput,
            addressInput,
            guardianFirstInput,
            guardianMiddleInput,
            guardianLastInput
        ].filter(field => field !== null);
        
        searchableFields.forEach(field => {
            field.setAttribute('placeholder', field.getAttribute('placeholder') || 'Type to search...');
            field.setAttribute('title', 'Start typing to search existing patients');
        });

        function createDropdown() {
            if (autocompleteDropdown) return autocompleteDropdown;

            autocompleteDropdown = document.createElement('div');
            autocompleteDropdown.className = 'patient-autocomplete-dropdown';
            autocompleteDropdown.style.display = 'none';
            
            const formGroup = firstNameInput.closest('.usr-form-group');
            if (formGroup) {
                formGroup.style.position = 'relative';
                formGroup.appendChild(autocompleteDropdown);
            }

            return autocompleteDropdown;
        }

        function showDropdown() {
            if (!autocompleteDropdown) return;
            autocompleteDropdown.style.display = 'block';
        }

        function hideDropdown() {
            if (!autocompleteDropdown) return;
            autocompleteDropdown.style.display = 'none';
            selectedPatientIndex = -1;
        }

        function formatPatientName(patient) {
            const parts = [patient.first_name];
            if (patient.middle_name) parts.push(patient.middle_name);
            parts.push(patient.last_name);
            return parts.join(' ');
        }

        function calculateAge(birthDate) {
            const today = new Date();
            const birth = new Date(birthDate);
            let age = today.getFullYear() - birth.getFullYear();
            const monthDiff = today.getMonth() - birth.getMonth();
            
            if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birth.getDate())) {
                age--;
            }
            
            if (age < 1) {
                const months = (today.getFullYear() - birth.getFullYear()) * 12 + monthDiff;
                return months <= 0 ? 'Newborn' : `${months} month${months !== 1 ? 's' : ''}`;
            }
            
            return `${age} year${age !== 1 ? 's' : ''}`;
        }

        function renderResults(patients) {
            if (!autocompleteDropdown) createDropdown();
            
            currentResults = patients;
            selectedPatientIndex = -1;

            if (!patients || patients.length === 0) {
                autocompleteDropdown.innerHTML = '<div class="patient-autocomplete-empty">No patients found</div>';
                showDropdown();
                return;
            }

            let html = '<div class="patient-autocomplete-list">';
            
            patients.forEach((patient, index) => {
                const fullName = formatPatientName(patient);
                const age = calculateAge(patient.birth_date);
                const guardianName = patient.guardian_first_name && patient.guardian_last_name
                    ? `${patient.guardian_first_name} ${patient.guardian_last_name}`
                    : 'Unknown';
                
                const photoHtml = patient.photo_url
                    ? `<img src="${patient.photo_url}" alt="${fullName}" onerror="this.parentElement.innerHTML='<i class=\\'bi bi-person-fill\\'></i>'">`
                    : `<i class="bi bi-person-fill"></i>`;

                html += `
                    <div class="patient-autocomplete-item" data-index="${index}" data-patient-id="${patient.patient_id}">
                        <div class="patient-autocomplete-photo">
                            ${photoHtml}
                        </div>
                        <div class="patient-autocomplete-info">
                            <div class="patient-autocomplete-name">${fullName}</div>
                            <div class="patient-autocomplete-details">
                                ${age} old • Guardian: ${guardianName}
                            </div>
                        </div>
                        <div class="patient-autocomplete-arrow">
                            <i class="bi bi-arrow-right-circle"></i>
                        </div>
                    </div>
                `;
            });
            
            html += '</div>';
            autocompleteDropdown.innerHTML = html;

            autocompleteDropdown.querySelectorAll('.patient-autocomplete-item').forEach((item) => {
                item.addEventListener('click', () => {
                    const patientId = parseInt(item.dataset.patientId, 10);
                    selectPatient(patientId);
                });

                item.addEventListener('mouseenter', () => {
                    autocompleteDropdown.querySelectorAll('.patient-autocomplete-item').forEach((i) => {
                        i.classList.remove('selected');
                    });
                    item.classList.add('selected');
                    selectedPatientIndex = parseInt(item.dataset.index, 10);
                });
            });

            showDropdown();
        }

        function countActiveFilters() {
            let count = 0;
            if (firstNameInput?.value.trim().length >= 2) count++;
            if (middleNameInput?.value.trim().length >= 2) count++;
            if (lastNameInput?.value.trim().length >= 2) count++;
            if (contactInput?.value.trim().length >= 2) count++;
            if (addressInput?.value.trim().length >= 2) count++;
            if (guardianFirstInput?.value.trim().length >= 2) count++;
            if (guardianMiddleInput?.value.trim().length >= 2) count++;
            if (guardianLastInput?.value.trim().length >= 2) count++;
            return count;
        }

        function searchPatients(query) {
            if (!query || query.trim().length < 2) {
                hideDropdown();
                return;
            }

            if (!autocompleteDropdown) createDropdown();
            autocompleteDropdown.innerHTML = '<div class="patient-autocomplete-loading"><i class="bi bi-hourglass-split"></i> Searching...</div>';
            showDropdown();

            const filters = {
                first_name: firstNameInput?.value.trim() || '',
                middle_name: middleNameInput?.value.trim() || '',
                last_name: lastNameInput?.value.trim() || '',
                contact: contactInput?.value.trim() || '',
                address: addressInput?.value.trim() || '',
                guardian_first: guardianFirstInput?.value.trim() || '',
                guardian_middle: guardianMiddleInput?.value.trim() || '',
                guardian_last: guardianLastInput?.value.trim() || ''
            };

            const queryParams = new URLSearchParams();
            queryParams.append('action', 'search_patients');
            queryParams.append('query', query);
            
            Object.keys(filters).forEach(key => {
                if (filters[key] && filters[key].length >= 2) {
                    queryParams.append(key, filters[key]);
                }
            });

            fetch(`${appointmentApiUrl}?${queryParams.toString()}`)
                .then((response) => response.json())
                .then((data) => {
                    if (data.success && data.patients) {
                        const filteredPatients = filterPatientsByAllFields(data.patients, filters);
                        renderResults(filteredPatients);
                    } else {
                        renderResults([]);
                    }
                })
                .catch((error) => {
                    console.error('Patient search failed:', error);
                    autocompleteDropdown.innerHTML = '<div class="patient-autocomplete-error">Search failed. Please try again.</div>';
                    showDropdown();
                });
        }

        function filterPatientsByAllFields(patients, filters) {
            return patients.filter(patient => {
                let matches = true;

                if (filters.first_name && filters.first_name.length >= 2) {
                    matches = matches && patient.first_name && 
                        patient.first_name.toLowerCase().includes(filters.first_name.toLowerCase());
                }

                if (filters.middle_name && filters.middle_name.length >= 2) {
                    matches = matches && patient.middle_name && 
                        patient.middle_name.toLowerCase().includes(filters.middle_name.toLowerCase());
                }

                if (filters.last_name && filters.last_name.length >= 2) {
                    matches = matches && patient.last_name && 
                        patient.last_name.toLowerCase().includes(filters.last_name.toLowerCase());
                }

                if (filters.contact && filters.contact.length >= 2) {
                    matches = matches && patient.contact_number && 
                        patient.contact_number.includes(filters.contact);
                }

                if (filters.address && filters.address.length >= 2) {
                    matches = matches && patient.address && 
                        patient.address.toLowerCase().includes(filters.address.toLowerCase());
                }

                if (filters.guardian_first && filters.guardian_first.length >= 2) {
                    matches = matches && patient.guardian_first_name && 
                        patient.guardian_first_name.toLowerCase().includes(filters.guardian_first.toLowerCase());
                }

                if (filters.guardian_middle && filters.guardian_middle.length >= 2) {
                    matches = matches && patient.guardian_middle_name && 
                        patient.guardian_middle_name.toLowerCase().includes(filters.guardian_middle.toLowerCase());
                }

                if (filters.guardian_last && filters.guardian_last.length >= 2) {
                    matches = matches && patient.guardian_last_name && 
                        patient.guardian_last_name.toLowerCase().includes(filters.guardian_last.toLowerCase());
                }

                return matches;
            });
        }

        function selectPatient(patientId) {
            hideDropdown();
            
            if (window.Alert?.toastInfo) {
                window.Alert.toastInfo('Loading patient information...');
            }

            const detailsUrl = new URL(appointmentApiUrl, window.location.origin);
            detailsUrl.searchParams.set('action', 'get_patient_details');
            detailsUrl.searchParams.set('patient_id', String(patientId));
            fetch(detailsUrl.toString())
                .then((response) => response.json())
                .then((data) => {
                    if (data.success && data.patient) {
                        fillPatientForm(data.patient);
                        if (window.Alert?.toastSuccess) {
                            window.Alert.toastSuccess('Patient information loaded successfully!');
                        }
                    } else {
                        if (window.Alert?.toastError) {
                            window.Alert.toastError('Failed to load patient details.');
                        }
                    }
                })
                .catch((error) => {
                    console.error('Failed to fetch patient details:', error);
                    if (window.Alert?.toastError) {
                        window.Alert.toastError('Failed to load patient information.');
                    }
                });
        }

        function fillPatientForm(patient) {
            document.getElementById('walkInFirstName').value = patient.first_name || '';
            document.getElementById('walkInMiddleName').value = patient.middle_name || '';
            document.getElementById('walkInLastName').value = patient.last_name || '';
            document.getElementById('walkInBirthDate').value = patient.birth_date || '';
            document.getElementById('walkInBirthTime').value = patient.birth_time || '';
            
            const sexSelect = document.getElementById('walkInSex');
            if (sexSelect) {
                sexSelect.value = patient.sex || '';
            } else {
                const sexRadios = document.querySelectorAll('input[name="sex"]');
                sexRadios.forEach((radio) => {
                    radio.checked = radio.value === patient.sex;
                });
            }

            const bloodTypeSelect = document.getElementById('walkInBloodType');
            if (bloodTypeSelect && patient.blood_type) {
                bloodTypeSelect.value = patient.blood_type;
            }

            const philhealthInput = document.getElementById('walkInPhilhealth') || document.getElementById('walkInPhilHealth');
            if (philhealthInput) {
                philhealthInput.value = patient.philhealth_no || '';
            }

            document.getElementById('walkInAddress').value = patient.address || '';
            const contactInput = document.getElementById('walkInContact') || document.getElementById('walkInContactNumber');
            if (contactInput) {
                contactInput.value = patient.contact_number || '';
            }

            const photoInput = document.getElementById('walkInPhoto');
            const form = document.getElementById('walkInAppointmentForm');
            if (patient.photo && form) {
                form.dataset.existingPatientPhoto = patient.photo;
                form.dataset.hasExistingPhoto = 'true';
                
                displayPhotoPreview(patient.photo_url);
            }

            const guardianFirstInput = document.getElementById('walkInGuardianFirst') || document.getElementById('walkInGuardianFirstName');
            const guardianMiddleInput = document.getElementById('walkInGuardianMiddle') || document.getElementById('walkInGuardianMiddleName');
            const guardianLastInput = document.getElementById('walkInGuardianLast') || document.getElementById('walkInGuardianLastName');
            const guardianRelationshipSelect = document.getElementById('walkInGuardianRelationship') || document.getElementById('walkInRelationship');
            const guardianContactInput = document.getElementById('walkInGuardianContact');
            
            if (guardianFirstInput) guardianFirstInput.value = patient.guardian_first_name || '';
            if (guardianMiddleInput) guardianMiddleInput.value = patient.guardian_middle_name || '';
            if (guardianLastInput) guardianLastInput.value = patient.guardian_last_name || '';
            if (guardianRelationshipSelect && patient.guardian_relationship) {
                guardianRelationshipSelect.value = patient.guardian_relationship;
            }
            if (guardianContactInput) guardianContactInput.value = patient.guardian_contact || '';
            
            const guardianEmail = document.getElementById('walkInGuardianEmail');
            if (guardianEmail) guardianEmail.value = patient.guardian_email || '';
            
            const guardianAddress = document.getElementById('walkInGuardianAddress');
            if (guardianAddress) guardianAddress.value = patient.guardian_address || '';

            if (form) {
                form.dataset.existingPatientId = patient.patient_id;
            }

            const existingPatientIdInput = document.getElementById('walkInExistingPatientId');
            if (existingPatientIdInput) {
                existingPatientIdInput.value = patient.patient_id;
            }

            form.dataset.originalPatientData = JSON.stringify({
                first_name:             patient.first_name        || '',
                middle_name:            patient.middle_name       || '',
                last_name:              patient.last_name         || '',
                birth_date:             patient.birth_date        || '',
                birth_time:             patient.birth_time        || '',
                sex:                    patient.sex               || '',
                blood_type:             patient.blood_type        || '',
                contact_number:         patient.contact_number    || '',
                philhealth_no:          patient.philhealth_no     || '',
                address:                patient.address           || '',
                guardian_first_name:    patient.guardian_first_name  || '',
                guardian_middle_name:   patient.guardian_middle_name || '',
                guardian_last_name:     patient.guardian_last_name   || '',
                guardian_relationship:  patient.guardian_relationship || '',
                guardian_contact:       patient.guardian_contact  || '',
            });

            if (photoInput) {
                photoInput.removeAttribute('required');
            }

            if (searchableFields[0]) {
                searchableFields[0].dispatchEvent(new Event('blur'));
            }

            if (typeof window._walkInStep1ClearCheck === 'function') {
                window._walkInStep1ClearCheck();
            }
        }

        function displayPhotoPreview(photoUrl) {
            const photoInput = document.getElementById('walkInPhoto');
            if (!photoInput) return;

            let preview = document.getElementById('walkInPhotoPreview');
            if (!preview) {
                preview = document.createElement('div');
                preview.id = 'walkInPhotoPreview';
                preview.className = 'patient-photo-preview';
                photoInput.parentElement.appendChild(preview);
            }

            preview.innerHTML = `
                <div class="photo-preview-container">
                    <img src="${photoUrl}" alt="Patient photo" onerror="this.parentElement.innerHTML='<div class=\\'photo-preview-placeholder\\'><i class=\\'bi bi-person-fill\\'></i></div><div class=\\'photo-preview-label\\'><i class=\\'bi bi-check-circle-fill\\'></i> Existing photo will be used</div>'">
                    <div class="photo-preview-label">
                        <i class="bi bi-check-circle-fill"></i> Existing photo will be used
                    </div>
                </div>
            `;
        }

        function handleKeyDown(event) {
            if (!autocompleteDropdown || autocompleteDropdown.style.display === 'none') return;

            const items = autocompleteDropdown.querySelectorAll('.patient-autocomplete-item');
            if (items.length === 0) return;

            switch (event.key) {
                case 'ArrowDown':
                    event.preventDefault();
                    selectedPatientIndex = Math.min(selectedPatientIndex + 1, items.length - 1);
                    updateSelection(items);
                    break;

                case 'ArrowUp':
                    event.preventDefault();
                    selectedPatientIndex = Math.max(selectedPatientIndex - 1, 0);
                    updateSelection(items);
                    break;

                case 'Enter':
                    event.preventDefault();
                    if (selectedPatientIndex >= 0 && selectedPatientIndex < currentResults.length) {
                        const patientId = currentResults[selectedPatientIndex].patient_id;
                        selectPatient(patientId);
                    }
                    break;

                case 'Escape':
                    event.preventDefault();
                    hideDropdown();
                    break;
            }
        }

        function updateSelection(items) {
            items.forEach((item, index) => {
                item.classList.toggle('selected', index === selectedPatientIndex);
                if (index === selectedPatientIndex) {
                    item.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
                }
            });
        }

        const fieldToDataKey = {
            walkInFirstName:            'first_name',
            walkInMiddleName:           'middle_name',
            walkInLastName:             'last_name',
            walkInBirthDate:            'birth_date',
            walkInBirthTime:            'birth_time',
            walkInSex:                  'sex',
            walkInBloodType:            'blood_type',
            walkInContact:              'contact_number',
            walkInPhilhealth:           'philhealth_no',
            walkInAddress:              'address',
            walkInGuardianFirst:        'guardian_first_name',
            walkInGuardianMiddle:       'guardian_middle_name',
            walkInGuardianLast:         'guardian_last_name',
            walkInGuardianRelationship: 'guardian_relationship',
            walkInGuardianContact:      'guardian_contact',
        };

        function getOriginalData() {
            const form = document.getElementById('walkInAppointmentForm');
            if (!form || !form.dataset.originalPatientData) return null;
            try { return JSON.parse(form.dataset.originalPatientData); } catch (_) { return null; }
        }

        function checkFieldChange(fieldEl) {
            const original = getOriginalData();
            if (!original) { fieldEl.classList.remove('walkin-field-changed'); removeFieldHint(fieldEl); return; }
            const key = fieldToDataKey[fieldEl.id];
            if (!key) return;
            const oldVal = (original[key] || '').trim();
            const newVal = (fieldEl.value || '').trim();
            const changed = oldVal !== newVal;
            fieldEl.classList.toggle('walkin-field-changed', changed);
            if (changed) addFieldHint(fieldEl); else removeFieldHint(fieldEl);
        }

        function addFieldHint(fieldEl) {
            const group = fieldEl.closest('.usr-form-group');
            if (!group) return;
            if (group.querySelector('.walkin-field-hint')) return;            const hint = document.createElement('span');
            hint.className = 'walkin-field-hint';
            hint.textContent = 'This field has been modified and the patient record will be updated upon saving the appointment.';
            group.appendChild(hint);
        }

        function removeFieldHint(fieldEl) {
            const group = fieldEl.closest('.usr-form-group');
            if (!group) return;
            group.querySelector('.walkin-field-hint')?.remove();
        }

        function updateChangeNotice() {
        }

        searchableFields.forEach((field) => {
            field.addEventListener('input', (event) => {
                const query = event.target.value.trim();
                checkFieldChange(event.target);
                updateChangeNotice();

                clearTimeout(searchTimeout);
                
                if (query.length < 2) {
                    hideDropdown();
                    return;
                }

                searchTimeout = setTimeout(() => {
                    searchPatients(query);
                    positionDropdownNear(event.target);
                }, 300);
            });

            field.addEventListener('keydown', handleKeyDown);

            field.addEventListener('focus', () => {
                const query = field.value.trim();
                if (query.length >= 2 && currentResults.length > 0) {
                    showDropdown();
                    positionDropdownNear(field);
                }
            });
        });

        ['walkInSex', 'walkInBloodType', 'walkInGuardianRelationship'].forEach(id => {
            document.getElementById(id)?.addEventListener('change', (e) => {
                checkFieldChange(e.target);
                updateChangeNotice();
            });
        });


        document.addEventListener('click', (event) => {
            const isSearchableField = searchableFields.some(field => field === event.target);
            if (!event.target.closest('.usr-form-group') || !isSearchableField) {
                hideDropdown();
            }
        });
        
        function positionDropdownNear(field) {
            if (!autocompleteDropdown) return;
            
            if (autocompleteDropdown.parentElement) {
                autocompleteDropdown.remove();
            }
            
            const formGroup = field.closest('.usr-form-group');
            if (formGroup) {
                formGroup.style.position = 'relative';
                formGroup.appendChild(autocompleteDropdown);
            }
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPatientAutocomplete);
    } else {
        initPatientAutocomplete();
    }
})();
