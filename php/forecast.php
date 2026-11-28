<?php
// Dự báo số lượt đặt sân bằng KNN Regression kết hợp RAG (Retrieval-Augmented Generation).
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/rag_engine.php';

$db = getDB();
$action = trim($_GET['action'] ?? 'forecast');
$targetDate = trim($_GET['date'] ?? date('Y-m-d', strtotime('+1 day')));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $targetDate)) {
    $targetDate = date('Y-m-d', strtotime('+1 day'));
}
$targetDow = (int)date('w', strtotime($targetDate));

$totalDays = (int)$db->query("SELECT COUNT(DISTINCT play_date) FROM bookings WHERE status IN ('confirmed', 'completed')")->fetchColumn();
$activeCourts = (int)$db->query("SELECT COUNT(*) FROM courts WHERE status = 'active'")->fetchColumn();

// Mỗi dòng là một mẫu huấn luyện thực tế: một khung giờ trong một ngày và số lượt đặt.
$sampleSql = "
    SELECT b.play_date, s.id AS slot_id, DAYOFWEEK(b.play_date) - 1 AS weekday,
           COUNT(b.id) AS booked
    FROM bookings b
    JOIN slots s ON s.id = b.slot_id
    WHERE b.status IN ('confirmed', 'completed')
    GROUP BY b.play_date, s.id
";
$sampleRows = $db->query($sampleSql)->fetchAll();
$samplesBySlot = [];
$allValues = [];

foreach ($sampleRows as $row) {
    $slotId = (int)$row['slot_id'];
    $sample = [
        'play_date' => $row['play_date'],
        'weekday' => (int)$row['weekday'],
        'booked' => (float)$row['booked']
    ];
    $samplesBySlot[$slotId][] = $sample;
    $allValues[] = $sample['booked'];
}

$slotRows = $db->query('SELECT id, start_time, end_time FROM slots ORDER BY id')->fetchAll();
$fallback = count($allValues) ? array_sum($allValues) / count($allValues) : 0;
$predictions = [];
$peakSlots = [];
$quietSlots = [];
$totalPredicted = 0;

foreach ($slotRows as $slot) {
    $slotId = (int)$slot['id'];
    $slotSamples = $samplesBySlot[$slotId] ?? [];

    // KNN: lấy tối đa 5 mẫu gần nhất theo thứ trong tuần.
    usort($slotSamples, function ($a, $b) use ($targetDow) {
        $distanceA = min(abs($a['weekday'] - $targetDow), 7 - abs($a['weekday'] - $targetDow));
        $distanceB = min(abs($b['weekday'] - $targetDow), 7 - abs($b['weekday'] - $targetDow));
        return $distanceA <=> $distanceB;
    });

    $nearest = array_slice($slotSamples, 0, 5);
    $weightedTotal = 0;
    $weightTotal = 0;
    foreach ($nearest as $sample) {
        $distance = min(abs($sample['weekday'] - $targetDow), 7 - abs($sample['weekday'] - $targetDow));
        $weight = 1 / (1 + $distance);
        $weightedTotal += $sample['booked'] * $weight;
        $weightTotal += $weight;
    }

    $predictedCount = $weightTotal ? $weightedTotal / $weightTotal : $fallback;
    $predictedCount = round($predictedCount, 1);
    $occupancy = $activeCourts > 0 ? min(100, round(($predictedCount / $activeCourts) * 100)) : 0;

    $item = [
        'id' => $slotId,
        'start_time' => $slot['start_time'],
        'end_time' => $slot['end_time'],
        'predicted' => $predictedCount,
        'capacity' => $activeCourts,
        'occupancy' => $occupancy,
        'neighbors_used' => count($nearest)
    ];

    $totalPredicted += $predictedCount;
    if (count($sampleRows) > 0) {
        if ($occupancy >= 65) $peakSlots[] = $item;
        if ($occupancy <= 30) $quietSlots[] = $item;
    }
    $predictions[] = $item;
}

usort($peakSlots, fn($a, $b) => $b['occupancy'] <=> $a['occupancy']);
usort($quietSlots, fn($a, $b) => $a['occupancy'] <=> $b['occupancy']);

// Đánh giá sai số thực tế (Leave-One-Out trên các mẫu hiện có, không dùng số liệu tự đặt).
$mean = count($allValues) ? array_sum($allValues) / count($allValues) : 0;
$absoluteError = 0;
$squaredError = 0;
$totalVariation = 0;
$evalCount = 0;

foreach ($samplesBySlot as $slotId => $slotList) {
    foreach ($slotList as $idx => $targetSample) {
        $others = $slotList;
        unset($others[$idx]);
        $others = array_values($others);
        if (empty($others)) {
            $pred = $mean;
        } else {
            $dow = $targetSample['weekday'];
            usort($others, function ($a, $b) use ($dow) {
                $dA = min(abs($a['weekday'] - $dow), 7 - abs($a['weekday'] - $dow));
                $dB = min(abs($b['weekday'] - $dow), 7 - abs($b['weekday'] - $dow));
                return $dA <=> $dB;
            });
            $kNearest = array_slice($others, 0, 5);
            $wSum = 0;
            $wTot = 0;
            foreach ($kNearest as $s) {
                $d = min(abs($s['weekday'] - $dow), 7 - abs($s['weekday'] - $dow));
                $w = 1 / (1 + $d);
                $wSum += $s['booked'] * $w;
                $wTot += $w;
            }
            $pred = $wTot > 0 ? ($wSum / $wTot) : $mean;
        }
        $err = $targetSample['booked'] - $pred;
        $absoluteError += abs($err);
        $squaredError += $err * $err;
        $totalVariation += ($targetSample['booked'] - $mean) * ($targetSample['booked'] - $mean);
        $evalCount++;
    }
}

$mae = $evalCount ? $absoluteError / $evalCount : 0;
$rmse = $evalCount ? sqrt($squaredError / $evalCount) : 0;
$r2 = $totalVariation > 0 ? round(1 - ($squaredError / $totalVariation), 3) : 0;

$forecastPayload = [
    'success' => true,
    'date' => $targetDate,
    'is_weekend' => in_array($targetDow, [0, 6], true),
    'available' => count($sampleRows) > 0,
    'model' => [
        'name' => 'KNN Regression + RAG (MySQL thực tế)',
        'samples' => count($sampleRows),
        'days' => $totalDays,
        'trainedAt' => date('Y-m-d H:i:s'),
        'metrics' => [
            'mae' => round($mae, 3),
            'rmse' => round($rmse, 3),
            'r2' => $r2
        ]
    ],
    'predictions' => $predictions,
    'avg_occupancy' => count($predictions) ? round(array_sum(array_column($predictions, 'occupancy')) / count($predictions), 1) : 0,
    'total_predicted' => round($totalPredicted, 1),
    'peak_slots' => $peakSlots,
    'quiet_slots' => $quietSlots,
    'active_courts' => $activeCourts
];

// Tích hợp RAG: xây dựng kho tri thức từ MySQL + kết quả KNN
$rag = new RagEngine();
$rag->buildCorpusFromDb($db, $forecastPayload);

if ($action === 'rag_query') {
    $rawBody = file_get_contents('php://input');
    $jsonBody = $rawBody ? json_decode($rawBody, true) : null;
    $query = trim($_GET['q'] ?? ($jsonBody['query'] ?? ''));
    if ($query === '') {
        $query = "Dự báo giờ chơi, sân và quy định đặt sân ngày {$targetDate}";
    }
    $retrieved = $rag->retrieve($query, 4);
    $ragResult = $rag->generateAnswer($query, $retrieved, $forecastPayload);

    jsonResponse([
        'success' => true,
        'date' => $targetDate,
        'rag' => $ragResult
    ]);
}

// Mặc định đính kèm tóm tắt RAG cho ngày dự báo
$defaultQuery = "Dự báo ngày {$targetDate} khung giờ cao điểm giờ vàng và thống kê lịch sử";
$defaultRetrieved = $rag->retrieve($defaultQuery, 4);
$forecastPayload['rag'] = $rag->generateAnswer($defaultQuery, $defaultRetrieved, $forecastPayload);

jsonResponse($forecastPayload);
