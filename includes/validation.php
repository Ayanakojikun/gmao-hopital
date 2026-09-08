<?php
/**
 * Fonctions de validation pour le Maroc
 */

/**
 * Valider un email marocain
 */
function validateMoroccanEmail($email) {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    
    // Vérifier que l'email se termine par .ma
    return str_ends_with(strtolower($email), '.ma');
}

/**
 * Valider un numéro de téléphone marocain
 */
function validateMoroccanPhone($phone) {
    // Nettoyer le numéro (enlever espaces, tirets, etc.)
    $phone = preg_replace('/[^0-9+]/', '', $phone);
    
    // Formats acceptés :
    // +212XXXXXXXXX (format international)
    // 0XXXXXXXXX (format national)
    // 212XXXXXXXXX (sans le +)
    
    // Format international avec +212
    if (preg_match('/^\+212[5-7][0-9]{8}$/', $phone)) {
        return true;
    }
    
    // Format international sans +
    if (preg_match('/^212[5-7][0-9]{8}$/', $phone)) {
        return true;
    }
    
    // Format national (commence par 0)
    if (preg_match('/^0[5-7][0-9]{8}$/', $phone)) {
        return true;
    }
    
    return false;
}

/**
 * Formater un numéro de téléphone marocain
 */
function formatMoroccanPhone($phone) {
    // Nettoyer le numéro
    $phone = preg_replace('/[^0-9+]/', '', $phone);
    
    // Si c'est un format national (0XXXXXXXXX), convertir en international
    if (preg_match('/^0([5-7][0-9]{8})$/', $phone, $matches)) {
        return '+212 ' . chunk_split($matches[1], 2, ' ');
    }
    
    // Si c'est déjà international
    if (preg_match('/^\+?212([5-7][0-9]{8})$/', $phone, $matches)) {
        return '+212 ' . chunk_split($matches[1], 2, ' ');
    }
    
    return $phone; // Retourner tel quel si format non reconnu
}

/**
 * Valider un code postal marocain
 */
function validateMoroccanPostalCode($code) {
    // Les codes postaux marocains sont composés de 5 chiffres
    return preg_match('/^[0-9]{5}$/', $code);
}

/**
 * Liste des villes principales du Maroc
 */
function getMoroccanCities() {
    return [
        'Casablanca',
        'Rabat',
        'Fès',
        'Marrakech',
        'Agadir',
        'Tanger',
        'Meknès',
        'Oujda',
        'Kenitra',
        'Tétouan',
        'Safi',
        'Mohammedia',
        'Khouribga',
        'El Jadida',
        'Béni Mellal',
        'Nador',
        'Taza',
        'Settat',
        'Berrechid',
        'Khemisset',
        'Inezgane',
        'Ksar El Kebir',
        'Larache',
        'Guelmim',
        'Berkane',
        'Taourirt',
        'Bouskoura',
        'Fquih Ben Salah',
        'Dcheira El Jihadia',
        'Ouarzazate'
    ];
}

/**
 * Valider une adresse marocaine
 */
function validateMoroccanAddress($address) {
    // Vérification basique : au moins 10 caractères
    return strlen(trim($address)) >= 10;
}

/**
 * Générer un numéro de téléphone marocain aléatoire (pour les tests)
 */
function generateRandomMoroccanPhone() {
    $prefixes = ['06', '07', '05']; // Préfixes mobiles marocains
    $prefix = $prefixes[array_rand($prefixes)];
    $number = $prefix . str_pad(rand(0, 99999999), 8, '0', STR_PAD_LEFT);
    return formatMoroccanPhone('0' . substr($number, 1));
}

/**
 * Générer un email marocain aléatoire (pour les tests)
 */
function generateRandomMoroccanEmail($name = null) {
    if (!$name) {
        $names = ['ahmed', 'fatima', 'mohammed', 'aicha', 'youssef', 'khadija', 'hassan', 'zineb'];
        $name = $names[array_rand($names)];
    }
    
    $domains = ['hospital.ma', 'clinic.ma', 'health.ma', 'medical.ma'];
    $domain = $domains[array_rand($domains)];
    
    return strtolower($name) . rand(1, 999) . '@' . $domain;
}

/**
 * Messages d'erreur en français pour la validation
 */
function getValidationMessages() {
    return [
        'email_invalid' => 'L\'adresse email doit être valide et se terminer par .ma',
        'phone_invalid' => 'Le numéro de téléphone doit être un numéro marocain valide (ex: +212 6 12 34 56 78)',
        'postal_code_invalid' => 'Le code postal doit contenir 5 chiffres',
        'address_invalid' => 'L\'adresse doit contenir au moins 10 caractères',
        'required_field' => 'Ce champ est obligatoire'
    ];
}
?>