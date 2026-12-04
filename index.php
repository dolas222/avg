<?php
$apiKey = getenv('FACEIT_API_TOKEN');
$nickname = $_GET['nick'] ?? 'd0la5';
$type = $_GET['type'] ?? 'avg'; // elo или avg

if (empty($apiKey)) { echo "Ошибка конфигурации"; exit; }

// Получить player_id и CS2 данные
$url = 'https://open.faceit.com/data/v4/players?nickname=' . urlencode($nickname);
$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $apiKey, 'Accept: application/json'],
    CURLOPT_TIMEOUT => 10,
]);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200 || $response === false) { echo "Игрок не найден"; exit; }
$data = json_decode($response, true);
$playerId = $data['player_id'] ?? null;
$cs2 = $data['games']['cs2'] ?? null;
if (!$playerId || !$cs2) { echo "Нет данных CS2"; exit; }

if ($type === 'elo') {
    echo "LVL: {$cs2['skill_level']}, ELO: {$cs2['faceit_elo']}";
} elseif ($type === 'avg') {
    // Запрос статистики
    $statsUrl = "https://open.faceit.com/data/v4/players/{$playerId}/stats/cs2";
    $ch = curl_init($statsUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $apiKey, 'Accept: application/json'],
        CURLOPT_TIMEOUT => 10,
    ]);
    $statsResponse = curl_exec($ch);
    $statsCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($statsCode !== 200 || $statsResponse === false) { echo "Нет данных"; exit; }
    $stats = json_decode($statsResponse, true);
    $life = $stats['lifetime'] ?? [];
    $kills = $life['Kills'] ?? '—';
    $kd = $life['Average K/D Ratio'] ?? '—';
    $kr = $life['Average K/R Ratio'] ?? '—';
    $adr = $life['ADR'] ?? '—';
    $hs = $life['Average Headshots %'] ?? '—';
    echo "LVL: {$cs2['skill_level']}, Убийства: {$kills}, K/D: {$kd}, K/R: {$kr}, ADR: {$adr}, % хедшотов: {$hs}%";
}