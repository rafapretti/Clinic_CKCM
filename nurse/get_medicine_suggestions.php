<?php
session_start();
require_once '../includes/db_connection.php';

header('Content-Type: application/json');

if (!isset($_POST['complaint'])) {
    echo json_encode(['success' => false, 'message' => 'No complaint provided']);
    exit;
}

$complaint = strtolower(trim($_POST['complaint']));

// AI Medicine Suggestion Logic - Maps symptoms/complaints to medicine categories
$medicineSuggestions = [
    // Fever and Pain
    'fever' => ['Paracetamol', 'Ibuprofen', 'Aspirin', 'Biogesic', 'Tempra'],
    'headache' => ['Paracetamol', 'Ibuprofen', 'Aspirin', 'Biogesic', 'Mefenamic Acid'],
    'pain' => ['Paracetamol', 'Ibuprofen', 'Mefenamic Acid', 'Aspirin'],
    'body ache' => ['Paracetamol', 'Ibuprofen', 'Mefenamic Acid'],
    'toothache' => ['Mefenamic Acid', 'Ibuprofen', 'Paracetamol'],
    
    // Cough and Cold
    'cough' => ['Lagundi', 'Salbutamol', 'Carbocisteine', 'Dextromethorphan'],
    'cold' => ['Bioflu', 'Neozep', 'Decolgen', 'Paracetamol'],
    'flu' => ['Bioflu', 'Neozep', 'Decolgen', 'Paracetamol'],
    'sore throat' => ['Strepsils', 'Lagundi', 'Paracetamol'],
    
    // Stomach Issues
    'stomach ache' => ['Buscopan', 'Kremil-S', 'Antacid', 'Hyoscine'],
    'diarrhea' => ['Loperamide', 'Diatabs', 'Imodium'],
    'constipation' => ['Dulcolax', 'Bisacodyl'],
    'acid reflux' => ['Omeprazole', 'Kremil-S', 'Antacid'],
    'indigestion' => ['Kremil-S', 'Antacid', 'Omeprazole'],
    
    // Allergies
    'allergy' => ['Cetirizine', 'Loratadine', 'Antihistamine'],
    'rash' => ['Cetirizine', 'Loratadine', 'Antihistamine'],
    'itchy' => ['Cetirizine', 'Loratadine', 'Antihistamine'],
    
    // Wounds and Infections
    'wound' => ['Betadine', 'Alcohol', 'Hydrogen Peroxide', 'Povidone Iodine'],
    'cut' => ['Betadine', 'Alcohol', 'Hydrogen Peroxide'],
    'infection' => ['Amoxicillin', 'Cefalexin', 'Antibiotic'],
    
    // Others
    'nausea' => ['Metoclopramide', 'Domperidone'],
    'vomiting' => ['Metoclopramide', 'Domperidone'],
    'dizziness' => ['Betahistine', 'Meclizine'],
    'asthma' => ['Salbutamol', 'Ventolin'],
];

// Find matching medicines based on complaint keywords
$suggestedMedicines = [];
foreach ($medicineSuggestions as $symptom => $medicines) {
    if (strpos($complaint, $symptom) !== false) {
        $suggestedMedicines = array_merge($suggestedMedicines, $medicines);
    }
}

// Remove duplicates
$suggestedMedicines = array_unique($suggestedMedicines);

if (empty($suggestedMedicines)) {
    echo json_encode([
        'success' => true, 
        'suggestions' => [],
        'message' => 'No specific medicine suggestions found. Please consult with a healthcare professional.'
    ]);
    exit;
}

// Check availability in medicines_tbl
$availableMedicines = [];
$placeholders = str_repeat('?,', count($suggestedMedicines) - 1) . '?';
$query = "SELECT medicine_name, stocks as quantity, expiration_date FROM medicines_tbl 
          WHERE medicine_name IN ($placeholders) AND stocks > 0 
          ORDER BY expiration_date ASC";

$stmt = $conn->prepare($query);
$stmt->bind_param(str_repeat('s', count($suggestedMedicines)), ...$suggestedMedicines);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $expiryDate = new DateTime($row['expiration_date']);
    $today = new DateTime();
    $daysUntilExpiry = $today->diff($expiryDate)->days;
    
    // Only suggest if not expired
    if ($expiryDate > $today) {
        $availableMedicines[] = [
            'name' => $row['medicine_name'],
            'quantity' => $row['quantity'],
            'expiry_date' => $row['expiration_date'],
            'days_until_expiry' => $daysUntilExpiry,
            'status' => $daysUntilExpiry < 30 ? 'expiring_soon' : 'available'
        ];
    }
}

$stmt->close();

echo json_encode([
    'success' => true,
    'suggestions' => $availableMedicines,
    'all_suggested' => $suggestedMedicines,
    'message' => count($availableMedicines) > 0 
        ? 'AI suggestions based on chief complaint' 
        : 'Suggested medicines are currently out of stock'
]);
?>
