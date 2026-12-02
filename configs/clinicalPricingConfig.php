<?php
declare(strict_types=1);

return [
    'consultation' => [
        'default_fee' => 500.00,
        'description' => 'Pediatric Consultation (physician consultation fee)',
    ],

    'physical_examination' => [
        'comprehensive_exam' => [
            'name' => 'Comprehensive Physical Examination',
            'price' => 500.00,
            'description' => 'Complete head-to-toe pediatric physical examination (HEENT, cardiovascular, respiratory, abdominal, musculoskeletal, neurological)',
        ],
        'growth_assessment' => [
            'name' => 'Growth & Development Assessment',
            'price' => 300.00,
            'description' => 'Anthropometric measurements with WHO growth standards evaluation (weight, height, head circumference)',
        ],
        'developmental_screening' => [
            'name' => 'Developmental Milestone Screening',
            'price' => 350.00,
            'description' => 'Age-appropriate developmental screening (gross motor, fine motor, language, social-emotional milestones)',
        ],
    ],

    'vital_signs' => [
        'vital_signs_monitoring' => [
            'name' => 'Vital Signs Monitoring',
            'price' => 250.00,
            'description' => 'Comprehensive vital signs assessment (temperature, blood pressure, pulse rate, respiratory rate, oxygen saturation)',
        ],
    ],

    'vaccines' => [
        'BCG' => [
            'name' => 'BCG (Bacillus Calmette–Guérin)',
            'price' => 750.00,
            'description' => 'Tuberculosis vaccine (Intradermal)',
        ],
        'Hepatitis B' => [
            'name' => 'Hepatitis B (Recombinant)',
            'price' => 850.00,
            'description' => 'Birth dose & pediatric series (Anterolateral thigh / Intramuscular)',
        ],
        'Pentavalent (DTP-HepB-Hib)' => [
            'name' => 'Pentavalent (DTP-HepB-Hib)',
            'price' => 1500.00,
            'description' => 'Diphtheria, Tetanus, Pertussis, Hep B, and Hib combined shot',
        ],
        'Hexavalent (DTaP-IPV-HepB-Hib)' => [
            'name' => 'Hexavalent (DTaP-IPV-HepB-Hib)',
            'price' => 2800.00,
            'description' => '6-in-1 combo vaccine (Acellular pertussis)',
        ],
        'Rotavirus' => [
            'name' => 'Rotavirus (Oral)',
            'price' => 1800.00,
            'description' => 'Live attenuated oral rotavirus vaccine (Gastroenteritis protection)',
        ],
        'PCV (Pneumococcal Conjugate)' => [
            'name' => 'PCV13 / PCV15 (Pneumococcal)',
            'price' => 2600.00,
            'description' => 'Invasive pneumococcal disease and pneumonia protection',
        ],
        'IPV (Inactivated Polio)' => [
            'name' => 'IPV (Inactivated Poliovirus)',
            'price' => 1100.00,
            'description' => 'Polio intramuscular injection',
        ],
        'Influenza' => [
            'name' => 'Influenza (Quadrivalent)',
            'price' => 950.00,
            'description' => 'Annual pediatric seasonal flu shot',
        ],
        'MMR' => [
            'name' => 'MMR (Measles, Mumps, Rubella)',
            'price' => 1200.00,
            'description' => 'Subcutaneous live attenuated viral vaccine',
        ],
        'Varicella' => [
            'name' => 'Varicella (Chickenpox)',
            'price' => 2200.00,
            'description' => 'Chickenpox subcutaneous immunization',
        ],
        'Hepatitis A' => [
            'name' => 'Hepatitis A (Pediatric)',
            'price' => 1900.00,
            'description' => 'Inactivated Hepatitis A 2-dose series',
        ],
    ],

    'screenings' => [
        'asq' => [
            'name' => 'ASQ-3 Developmental Screening',
            'price' => 350.00,
            'description' => 'Ages and Stages Questionnaires developmental assessment',
        ],
        'mchat' => [
            'name' => 'M-CHAT-R/F Autism Screening',
            'price' => 350.00,
            'description' => 'Modified Checklist for Autism in Toddlers assessment',
        ],
        'vision' => [
            'name' => 'Pediatric Vision Screening',
            'price' => 200.00,
            'description' => 'Red reflex, ocular motility, and visual acuity evaluation',
        ],
        'hearing' => [
            'name' => 'Pediatric Hearing Screening',
            'price' => 250.00,
            'description' => 'Auditory responsiveness and behavioral hearing check',
        ],
        'anemia' => [
            'name' => 'Micro-Capillary Hemoglobin / Anemia Screen',
            'price' => 300.00,
            'description' => 'Point-of-care anemia hemoglobin check',
        ],
    ],

    'medications' => [
        'Paracetamol Syrup (120 mg/5 mL)' => [
            'name' => 'Paracetamol Syrup 120 mg/5 mL (60 mL)',
            'price' => 120.00,
            'description' => 'Antipyretic / analgesic pediatric syrup',
        ],
        'Paracetamol Drops (100 mg/mL)' => [
            'name' => 'Paracetamol Drops 100 mg/mL (15 mL)',
            'price' => 150.00,
            'description' => 'Infant antipyretic calibrated dropper bottle',
        ],
        'Amoxicillin Suspension (250 mg/5 mL)' => [
            'name' => 'Amoxicillin Suspension 250 mg/5 mL (60 mL)',
            'price' => 180.00,
            'description' => 'Broad-spectrum pediatric antibacterial suspension',
        ],
        'Co-Amoxiclav Suspension (228.5 mg/5 mL)' => [
            'name' => 'Co-Amoxiclav Suspension 228.5 mg/5 mL (70 mL)',
            'price' => 380.00,
            'description' => 'Amoxicillin + Clavulanate antibacterial suspension',
        ],
        'Cetirizine Syrup (5 mg/5 mL)' => [
            'name' => 'Cetirizine Syrup 5 mg/5 mL (30 mL)',
            'price' => 160.00,
            'description' => 'Second-generation antihistamine syrup for allergic symptoms',
        ],
        'Salbutamol Syrup (2 mg/5 mL)' => [
            'name' => 'Salbutamol Syrup 2 mg/5 mL (60 mL)',
            'price' => 140.00,
            'description' => 'Bronchodilator syrup for bronchospasm and cough',
        ],
        'Zinc Sulfate Syrup (55 mg/5 mL)' => [
            'name' => 'Zinc Sulfate Syrup 55 mg/5 mL (60 mL)',
            'price' => 175.00,
            'description' => 'Gut mucosal regeneration and immune adjunct for acute diarrhea',
        ],
    ],

    'supplies' => [
        'syringe' => [
            'name' => 'Auto-disable Sterile Syringe with Needle',
            'price' => 35.00,
            'description' => 'Sterile single-use pediatric vaccination syringe',
        ],
        'nebulizer_kit' => [
            'name' => 'Pediatric Nebulizer Mask & Tubing Kit',
            'price' => 150.00,
            'description' => 'Single-patient aerosol inhalation therapy set',
        ],
        'alcohol_swab_gauze' => [
            'name' => 'Antiseptic Swab & Dressing Pack',
            'price' => 25.00,
            'description' => 'Skin prep and post-injection sterile bandage',
        ],
    ],
];
