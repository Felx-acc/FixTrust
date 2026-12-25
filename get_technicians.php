
<?php

require_once 'database.php';
checkRole('user');

header('Content-Type: application/json; charset=utf-8');

$specialityId = (int)($_GET['speciality_id'] ?? 0);

if ($specialityId <= 0) {
    echo json_encode([]);
    exit;
}

try {

    $stmt = $pdo->prepare("
        SELECT technician_id, technician_name
        FROM technician
        WHERE speciality_id = ?
          AND LOWER(COALESCE(technician_status, 'active')) = 'active'
        ORDER BY technician_name ASC
    ");

    $stmt->execute([$specialityId]);

    echo json_encode(
        $stmt->fetchAll(PDO::FETCH_ASSOC)
    );

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        'error' => 'Gagal mengambil data teknisi.'
    ]);

}

?>
