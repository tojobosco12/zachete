<?php
// =========================================
// ABSTRACTION DES PASSERELLES DE PAIEMENT
// =========================================
// Structure prévue pour brancher plus tard les vraies API :
//   - Mvola (via l'API Orange/Mvola Mobile Money)
//   - Airtel Money
//   - Orange Money
//
// Aujourd'hui, initierPaiement() simule un succès et retourne une
// référence de transaction générée localement. Pour brancher une vraie
// API, remplacer le corps de initierPaiement() en appelant le SDK/endpoint
// du prestataire, puis renvoyer la référence de transaction renvoyée.
// =========================================

// Liste des opérateurs de paiement disponibles (clé => libellé + icône + logo)
function getOperateursPaiement() {
    return [
        'MVOLA' => [
            'libelle'          => 'Mvola',
            'icone'            => 'fa-mobile-screen',
            'logo'             => url('assets/images/paiement/mvola.svg'),
            'desc'             => 'Paiement via Mvola',
            'destinataire'     => 'Najaina',
            'numeroDestinataire' => '0345371276',
        ],
        'AIRTEL_MONEY' => [
            'libelle'          => 'Airtel Money',
            'icone'            => 'fa-bolt',
            'logo'             => url('assets/images/paiement/airtel-money.svg'),
            'desc'             => 'Paiement via Airtel Money',
            'destinataire'     => 'Finaritra',
            'numeroDestinataire' => '0333247558',
        ],
        'ORANGE_MONEY' => [
            'libelle'          => 'Orange Money',
            'icone'            => 'fa-wallet',
            'logo'             => url('assets/images/paiement/orange-money.svg'),
            'desc'             => 'Paiement via Orange Money',
            'destinataire'     => 'RAVELONTSOA NAJAINA VAHATRA HIANJINAH',
            'numeroDestinataire' => '0372233630',
        ],
    ];
}

// Vérifie qu'un opérateur donné est bien dans la liste autorisée
function operateurPaiementValide($operateur) {
    return array_key_exists($operateur, getOperateursPaiement());
}

// Initialise un paiement auprès de la passerelle.
// Retourne la référence de transaction en cas de succès, false en cas d'échec.
//
// TODO : brancher ici les vraies API (Mvola / Airtel Money / Orange Money).
function initierPaiement($idCommande, $operateur, $telephone, $montant) {
    if (!operateurPaiementValide($operateur)) {
        return false;
    }

    // --- Simulation : génère une référence locale ---
    $prefix = [
        'MVOLA'         => 'MVL',
        'AIRTEL_MONEY'  => 'ATM',
        'ORANGE_MONEY'  => 'ORM',
    ][$operateur];
    $reference = $prefix . '-' . $idCommande . '-' . time();

    // TODO: ici, appeler la passerelle réelle et vérifier la réponse.
    // Exemple (pseudo) :
    //   $client->initierPaiement([
    //       'orderId' => $idCommande,
    //       'phone'   => $telephone,
    //       'amount'  => $montant,
    //       'operator'=> $operateur,
    //   ]);
    //   return $reponse['referenceTransaction'];

    return $reference;
}