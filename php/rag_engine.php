<?php
// ============================================================
// RAG ENGINE (Retrieval-Augmented Generation) CHO HỆ THỐNG HỌC MÁY
// Chỉ sử dụng dữ liệu thực tế từ MySQL (không dùng dữ liệu/rate ảo)
// Phương pháp truy xuất: Vietnamese Tokenization + TF-IDF + Cosine Similarity
// ============================================================

class RagEngine
{
    /** @var array<int, array<string, mixed>> */
    private array $corpus = [];

    /** @var array<string, float> */
    private array $idf = [];

    /** @var array<int, array<string, float>> */
    private array $docVectors = [];

    private const STOPWORDS = [
        'là', 'và', 'của', 'có', 'cho', 'trong', 'các', 'những', 'được', 'với',
        'này', 'khi', 'nào', 'gì', 'tại', 'ở', 'để', 'từ', 'về', 'hay', 'hoặc',
        'như', 'thì', 'mà', 'bị', 'do', 'nên', 'cần', 'muốn', 'hãy', 'tôi', 'bạn',
        'la', 'va', 'cua', 'co', 'cho', 'trong', 'cac', 'nhung', 'duoc', 'voi',
        'nay', 'khi', 'nao', 'gi', 'tai', 'o', 'de', 'tu', 've', 'hay', 'hoac'
    ];

    /**
     * Xây dựng kho tri thức (Knowledge Corpus) trực tiếp từ CSDL thực tế.
     */
    public function buildCorpusFromDb(PDO $db, array $forecastContext = []): void
    {
        $this->corpus = [];

        // 1. Tri thức về sân & giá theo khung giờ thực tế
        $courts = $db->query("
            SELECT id, name, address, description, type, price, status, open_hour, close_hour
            FROM courts
            ORDER BY name ASC
        ")->fetchAll();

        $priceRows = $db->query("
            SELECT p.court_id, p.slot_id, p.amount, s.start_time, s.end_time
            FROM prices p
            JOIN slots s ON s.id = p.slot_id
            ORDER BY p.slot_id ASC
        ")->fetchAll();

        $pricesByCourt = [];
        foreach ($priceRows as $pr) {
            $pricesByCourt[$pr['court_id']][] = sprintf(
                '%s-%s: %s đ',
                $pr['start_time'],
                $pr['end_time'],
                number_format((int)$pr['amount'], 0, ',', '.')
            );
        }

        foreach ($courts as $c) {
            $statusLabel = $c['status'] === 'active' ? 'Đang hoạt động' : ($c['status'] === 'maintenance' ? 'Đang bảo trì' : 'Ngừng hoạt động');
            $customPricesText = !empty($pricesByCourt[$c['id']])
                ? 'Giá giờ cao điểm: ' . implode(', ', $pricesByCourt[$c['id']]) . '.'
                : 'Áp dụng đồng giá cơ bản cho mọi khung giờ.';

            $content = sprintf(
                'Sân %s (%s). Địa chỉ: %s. Trạng thái: %s. Giờ mở cửa: %02d:00 - %02d:00. Giá cơ bản: %s đ/giờ. %s Mô tả: %s',
                $c['name'],
                $c['type'],
                $c['address'],
                $statusLabel,
                (int)$c['open_hour'],
                (int)$c['close_hour'],
                number_format((int)$c['price'], 0, ',', '.'),
                $customPricesText,
                $c['description'] ?: 'Không có mô tả thêm.'
            );

            $this->corpus[] = [
                'id' => 'court:' . $c['id'],
                'type' => 'court',
                'title' => $c['name'],
                'content' => $content,
                'meta' => [
                    'court_id' => $c['id'],
                    'name' => $c['name'],
                    'type' => $c['type'],
                    'price' => (int)$c['price'],
                    'custom_prices' => $pricesByCourt[$c['id']] ?? [],
                    'status' => $c['status'],
                    'status_label' => $statusLabel,
                    'open_hour' => (int)$c['open_hour'],
                    'close_hour' => (int)$c['close_hour'],
                    'address' => $c['address']
                ]
            ];
        }

        // 2. Tri thức về quy định đặt sân từ bảng settings
        $settingsRows = $db->query("SELECT key_name, value FROM settings")->fetchAll();
        $settings = [];
        foreach ($settingsRows as $row) {
            $settings[$row['key_name']] = $row['value'];
        }
        $depositPct = isset($settings['deposit_rate']) ? round((float)$settings['deposit_rate'] * 100) : 30;
        $holdMinutes = isset($settings['hold_minutes']) ? (int)$settings['hold_minutes'] : 15;
        $cancelHours = isset($settings['cancel_before_hours']) ? (int)$settings['cancel_before_hours'] : 2;
        $appName = $settings['app_name'] ?? 'Cầu Lông Online Quy Nhơn';

        $this->corpus[] = [
            'id' => 'policy:booking',
            'type' => 'policy',
            'title' => 'Quy định đặt sân, giữ chỗ, đặt cọc và hủy lịch',
            'content' => sprintf(
                'Hệ thống %s áp dụng quy định: giữ chỗ tối đa %d phút khi tạo đơn mới, yêu cầu đặt cọc tối thiểu %d%% tổng tiền để xác nhận vé, và cho phép hủy lịch trước giờ chơi ít nhất %d giờ.',
                $appName,
                $holdMinutes,
                $depositPct,
                $cancelHours
            ),
            'meta' => [
                'deposit_percent' => $depositPct,
                'hold_minutes' => $holdMinutes,
                'cancel_before_hours' => $cancelHours
            ]
        ];

        // 3. Tri thức lịch sử đặt sân thực tế theo khung giờ (chỉ lấy từ dữ liệu thật)
        $slotStats = $db->query("
            SELECT s.id, s.start_time, s.end_time,
                   COUNT(b.id) AS total_bookings,
                   COUNT(DISTINCT b.play_date) AS active_days
            FROM slots s
            LEFT JOIN bookings b ON b.slot_id = s.id AND b.status IN ('confirmed', 'completed')
            GROUP BY s.id, s.start_time, s.end_time
            HAVING total_bookings > 0
            ORDER BY total_bookings DESC
        ")->fetchAll();

        if (!empty($slotStats)) {
            $topLines = [];
            foreach ($slotStats as $st) {
                $avgPerDay = round((float)$st['total_bookings'] / max(1, (int)$st['active_days']), 2);
                $topLines[] = sprintf(
                    '%s-%s (%d lượt trong %d ngày, trung bình %.2f lượt/ngày)',
                    $st['start_time'],
                    $st['end_time'],
                    (int)$st['total_bookings'],
                    (int)$st['active_days'],
                    $avgPerDay
                );
            }
            $this->corpus[] = [
                'id' => 'history:slots',
                'type' => 'history',
                'title' => 'Thống kê lịch sử đặt sân thực tế theo khung giờ',
                'content' => 'Dữ liệu đặt sân thực tế ghi nhận theo khung giờ: ' . implode('; ', $topLines) . '.',
                'meta' => ['count' => count($slotStats)]
            ];
        } else {
            $this->corpus[] = [
                'id' => 'history:empty',
                'type' => 'history',
                'title' => 'Trạng thái dữ liệu lịch sử đặt sân',
                'content' => 'Cơ sở dữ liệu hiện chưa có đơn đặt sân thực tế nào (0 mẫu lịch sử). Hệ thống sẽ tự động học khi có đơn xác nhận hoặc hoàn thành.',
                'meta' => ['count' => 0]
            ];
        }

        // 4. Tri thức ngữ cảnh dự báo ML cho ngày đang xem
        if (!empty($forecastContext)) {
            $date = $forecastContext['date'] ?? '';
            $samples = (int)($forecastContext['model']['samples'] ?? 0);
            $avgOcc = (float)($forecastContext['avg_occupancy'] ?? 0);
            $peak = $forecastContext['peak_slots'][0] ?? null;
            $quiet = $forecastContext['quiet_slots'][0] ?? null;

            $peakText = $peak
                ? sprintf('Khung giờ đông nhất: %s-%s (dự báo %.1f lượt, %s%% công suất).', $peak['start_time'], $peak['end_time'], $peak['predicted'], $peak['occupancy'])
                : 'Chưa ghi nhận khung giờ cao điểm (>=65% công suất).';
            $quietText = $quiet
                ? sprintf('Khung giờ trống/tiết kiệm nhất: %s-%s (dự báo %.1f lượt, %s%% công suất).', $quiet['start_time'], $quiet['end_time'], $quiet['predicted'], $quiet['occupancy'])
                : 'Chưa ghi nhận khung giờ vắng nổi bật (<=30% công suất).';

            $this->corpus[] = [
                'id' => 'forecast:' . $date,
                'type' => 'forecast',
                'title' => 'Kết quả dự báo KNN cho ngày ' . $date,
                'content' => sprintf(
                    'Dự báo nhu cầu ngày %s dựa trên %d mẫu lịch sử thực tế: công suất bình quân dự kiến %.1f%%. %s %s',
                    $date,
                    $samples,
                    $avgOcc,
                    $peakText,
                    $quietText
                ),
                'meta' => [
                    'date' => $date,
                    'samples' => $samples,
                    'avg_occupancy' => $avgOcc
                ]
            ];
        }

        $this->buildIndex();
    }

    /**
     * Xây dựng chỉ mục TF-IDF cho toàn bộ kho tri thức.
     */
    private function buildIndex(): void
    {
        $n = count($this->corpus);
        $this->idf = [];
        $this->docVectors = [];
        if ($n === 0) {
            return;
        }

        $df = [];
        $tokenizedDocs = [];
        foreach ($this->corpus as $idx => $doc) {
            $tokens = $this->tokenize($doc['title'] . ' ' . $doc['content']);
            $tokenizedDocs[$idx] = $tokens;
            foreach (array_unique($tokens) as $term) {
                $df[$term] = ($df[$term] ?? 0) + 1;
            }
        }

        foreach ($df as $term => $freq) {
            $this->idf[$term] = log((1 + $n) / (1 + $freq)) + 1.0;
        }

        foreach ($tokenizedDocs as $idx => $tokens) {
            $this->docVectors[$idx] = $this->toTfIdfVector($tokens);
        }
    }

    /**
     * Truy xuất Top-K tài liệu liên quan nhất bằng Cosine Similarity.
     *
     * @return array<int, array<string, mixed>>
     */
    public function retrieve(string $query, int $topK = 4): array
    {
        if (empty($this->corpus)) {
            return [];
        }

        $queryTokens = $this->tokenize($query);
        $queryVec = $this->toTfIdfVector($queryTokens);

        $scored = [];
        foreach ($this->corpus as $idx => $doc) {
            $score = $this->cosineSimilarity($queryVec, $this->docVectors[$idx] ?? []);
            $scored[] = [
                'id' => $doc['id'],
                'type' => $doc['type'],
                'title' => $doc['title'],
                'content' => $doc['content'],
                'meta' => $doc['meta'] ?? [],
                'score' => round($score, 4)
            ];
        }

        usort($scored, fn($a, $b) => $b['score'] <=> $a['score']);

        $matched = array_values(array_filter($scored, fn($item) => $item['score'] > 0));
        if (empty($matched) && trim($query) === '') {
            $priority = array_values(array_filter($scored, fn($item) => in_array($item['type'], ['forecast', 'history', 'policy'], true)));
            return array_slice($priority ?: $scored, 0, $topK);
        }

        return array_slice($matched, 0, $topK);
    }

    /**
     * Sinh câu trả lời trực tiếp, đúng trọng tâm câu hỏi dựa trên dữ liệu thực tế từ MySQL.
     *
     * @param array<int, array<string, mixed>> $retrievedDocs
     * @param array<string, mixed> $forecastData
     * @return array<string, mixed>
     */
    public function generateAnswer(string $query, array $retrievedDocs, array $forecastData = []): array
    {
        $targetDate = $forecastData['date'] ?? date('Y-m-d');
        $qNorm = $this->normalizeText($query);

        $courts = array_values(array_filter($this->corpus, fn($d) => $d['type'] === 'court'));
        $policyDoc = $this->findDocByType('policy');
        $historyDoc = $this->findDocByType('history');
        $forecastDoc = $this->findDocByType('forecast');

        $usedSources = [];
        $answer = '';

        // 1. Lời chào hoặc hỏi chung về khả năng trợ lý
        if ($this->hasAny($qNorm, ['xin chao', 'chao ban', 'hello', 'hi ', 'ban la ai', 'ho tro gi', 'giup gi'])) {
            $answer = "Chào bạn! Bạn cần hỏi về giá sân, địa chỉ, giờ ít đông hay quy định đặt sân?";
        }
        // 2. Kiểm tra xem người dùng có hỏi đích danh 1 sân cụ thể không
        elseif (!empty($matchedCourts = $this->matchCourtsInQuery($qNorm, $courts))) {
            $lines = [];
            foreach ($matchedCourts as $cDoc) {
                $m = $cDoc['meta'];
                $usedSources[] = $cDoc;
                if ($this->hasAny($qNorm, ['gia', 'bao nhieu', 'tien', 'phi', 'mac', 're'])) {
                    $custom = !empty($m['custom_prices']) ? ' (cao điểm: ' . implode(', ', $m['custom_prices']) . ')' : '';
                    $lines[] = "{$m['name']}: " . number_format($m['price'], 0, ',', '.') . " đ/giờ{$custom}.";
                } elseif ($this->hasAny($qNorm, ['dia chi', 'o dau', 'cho nao', 'vi tri'])) {
                    $lines[] = "{$m['name']}: {$m['address']}.";
                } elseif ($this->hasAny($qNorm, ['gio', 'mo cua', 'dong cua'])) {
                    $lines[] = "{$m['name']}: mở cửa " . sprintf('%02d:00 – %02d:00', $m['open_hour'], $m['close_hour']) . ".";
                } elseif ($this->hasAny($qNorm, ['trang thai', 'hoat dong', 'bao tri'])) {
                    $lines[] = "{$m['name']}: {$m['status_label']}.";
                } else {
                    $lines[] = "{$m['name']} (" . number_format($m['price'], 0, ',', '.') . " đ/giờ, " . sprintf('%02d:00–%02d:00', $m['open_hour'], $m['close_hour']) . ") – {$m['address']}.";
                }
            }
            $answer = implode("\n", $lines);
        }
        // 3. Hỏi về quy định đặt cọc / giữ chỗ / hủy sân
        elseif ($this->hasAny($qNorm, ['quy dinh', 'coc', 'dat coc', 'giu cho', 'huy', 'hoan', 'chinh sach'])) {
            if ($policyDoc) {
                $m = $policyDoc['meta'];
                $usedSources[] = $policyDoc;
                if ($this->hasAny($qNorm, ['giu cho', 'bao lau', 'het han']) && !$this->hasAny($qNorm, ['coc', 'huy'])) {
                    $answer = "Thời gian giữ chỗ tối đa là {$m['hold_minutes']} phút.";
                } elseif ($this->hasAny($qNorm, ['huy', 'hoan']) && !$this->hasAny($qNorm, ['coc', 'giu cho'])) {
                    $answer = "Bạn có thể hủy lịch trước giờ chơi ít nhất {$m['cancel_before_hours']} giờ.";
                } elseif ($this->hasAny($qNorm, ['coc', 'dat coc']) && !$this->hasAny($qNorm, ['huy', 'giu cho'])) {
                    $answer = "Đặt cọc tối thiểu {$m['deposit_percent']}% tổng tiền sân để xác nhận vé.";
                } else {
                    $answer = "Giữ chỗ {$m['hold_minutes']} phút · Đặt cọc tối thiểu {$m['deposit_percent']}% · Hủy trước giờ chơi ít nhất {$m['cancel_before_hours']} giờ.";
                }
            }
        }
        // 4. Hỏi về giờ ít đông / giờ vàng / cao điểm / dự báo
        elseif ($this->hasAny($qNorm, ['it dong', 'vang', 'gio vang', 'cao diem', 'dong nhat', 'du bao', 'mat do', 'khung gio', 'choi gio nao', 'gio nao'])) {
            if ($forecastDoc) {
                $usedSources[] = $forecastDoc;
            }
            $samples = (int)($forecastData['model']['samples'] ?? 0);
            $peakSlots = $forecastData['peak_slots'] ?? [];
            $quietSlots = $forecastData['quiet_slots'] ?? [];

            if ($samples === 0) {
                $answer = "Ngày {$targetDate} chưa có dữ liệu đặt sân thực tế để dự báo giờ đông/vắng.";
            } else {
                $parts = [];
                $askQuiet = $this->hasAny($qNorm, ['it dong', 'vang', 'gio vang', 'tiet kiem']);
                $askPeak = $this->hasAny($qNorm, ['cao diem', 'dong nhat']);

                if ($askQuiet || !$askPeak) {
                    if (!empty($quietSlots)) {
                        $list = array_map(fn($s) => "{$s['start_time']}–{$s['end_time']} ({$s['occupancy']}%)", array_slice($quietSlots, 0, 3));
                        $parts[] = "Giờ ít đông ({$targetDate}): " . implode(', ', $list) . ".";
                    } else {
                        $parts[] = "Ngày {$targetDate} không có khung giờ vắng nổi bật (<=30%).";
                    }
                }
                if ($askPeak || !$askQuiet) {
                    if (!empty($peakSlots)) {
                        $list = array_map(fn($s) => "{$s['start_time']}–{$s['end_time']} ({$s['occupancy']}%)", array_slice($peakSlots, 0, 3));
                        $parts[] = "Giờ cao điểm ({$targetDate}): " . implode(', ', $list) . ".";
                    } else {
                        $parts[] = "Ngày {$targetDate} không có khung giờ cao điểm (>=65%).";
                    }
                }
                $answer = implode("\n", $parts);
            }
        }
        // 5. Hỏi về giá sân chung / sân rẻ nhất / đắt nhất
        elseif ($this->hasAny($qNorm, ['gia', 'bao nhieu', 're nhat', 'thap nhat', 'cao nhat', 'dat nhat', 'tien san', 'bang gia'])) {
            if (!empty($courts)) {
                $sorted = $courts;
                usort($sorted, fn($a, $b) => ($a['meta']['price'] ?? 0) <=> ($b['meta']['price'] ?? 0));

                if ($this->hasAny($qNorm, ['re nhat', 'thap nhat'])) {
                    $c = $sorted[0];
                    $usedSources[] = $c;
                    $answer = "Sân giá thấp nhất là {$c['meta']['name']}: " . number_format($c['meta']['price'], 0, ',', '.') . " đ/giờ.";
                } elseif ($this->hasAny($qNorm, ['cao nhat', 'dat nhat'])) {
                    $c = $sorted[count($sorted) - 1];
                    $usedSources[] = $c;
                    $answer = "Sân giá cao nhất là {$c['meta']['name']}: " . number_format($c['meta']['price'], 0, ',', '.') . " đ/giờ.";
                } else {
                    $usedSources = array_slice($sorted, 0, 4);
                    $lines = [];
                    foreach ($sorted as $cDoc) {
                        $m = $cDoc['meta'];
                        $custom = !empty($m['custom_prices']) ? ' (cao điểm: ' . implode(', ', $m['custom_prices']) . ')' : '';
                        $lines[] = "• {$m['name']}: " . number_format($m['price'], 0, ',', '.') . " đ/giờ{$custom}";
                    }
                    $answer = implode("\n", $lines);
                }
            }
        }
        // 6. Hỏi về danh sách sân / địa chỉ / giờ mở cửa / trạng thái
        elseif ($this->hasAny($qNorm, ['san nao', 'danh sach', 'may san', 'dia chi', 'o dau', 'mo cua', 'dong cua', 'bao tri', 'hoat dong'])) {
            if (!empty($courts)) {
                $filtered = $courts;
                if ($this->hasAny($qNorm, ['bao tri'])) {
                    $filtered = array_values(array_filter($courts, fn($c) => ($c['meta']['status'] ?? '') === 'maintenance'));
                } elseif ($this->hasAny($qNorm, ['dang hoat dong', 'con san'])) {
                    $filtered = array_values(array_filter($courts, fn($c) => ($c['meta']['status'] ?? '') === 'active'));
                }

                if (empty($filtered)) {
                    $answer = "Hiện không có sân nào thuộc trạng thái bạn hỏi.";
                } else {
                    $usedSources = array_slice($filtered, 0, 4);
                    $lines = [];
                    foreach ($filtered as $cDoc) {
                        $m = $cDoc['meta'];
                        $hours = sprintf('%02d:00–%02d:00', $m['open_hour'], $m['close_hour']);
                        $lines[] = "• {$m['name']} ({$m['status_label']}, {$hours}) – {$m['address']}";
                    }
                    $answer = implode("\n", $lines);
                }
            }
        }
        // 7. Hỏi về thống kê / lịch sử đặt sân
        elseif ($this->hasAny($qNorm, ['lich su', 'thong ke', 'luot dat', 'da dat'])) {
            if ($historyDoc) {
                $usedSources[] = $historyDoc;
                $answer = $historyDoc['content'];
            }
        }

        // 8. Fallback: dùng kết quả truy xuất TF-IDF nếu có độ khớp > 0
        if ($answer === '') {
            if (!empty($retrievedDocs)) {
                $topDoc = $retrievedDocs[0];
                $usedSources = [$topDoc];
                $answer = $topDoc['content'];
            } else {
                $answer = "Chưa có dữ liệu khớp với câu hỏi này. Bạn hãy hỏi cụ thể về tên sân, giá, địa chỉ, giờ ít đông hoặc quy định đặt cọc.";
            }
        }

        return [
            'query' => $query,
            'method' => 'Intent + TF-IDF Cosine RAG (MySQL Grounded)',
            'corpus_size' => count($this->corpus),
            'answer' => $answer,
            'sources' => array_map(function ($d) {
                return [
                    'id' => $d['id'],
                    'type' => $d['type'],
                    'title' => $d['title'],
                    'snippet' => $d['content'],
                    'score' => $d['score'] ?? 1.0
                ];
            }, $usedSources)
        ];
    }

    private function normalizeText(string $text): string
    {
        $lower = mb_strtolower(trim($text), 'UTF-8');
        $ascii = $this->stripAccents($lower);
        return preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $ascii) ?? $ascii;
    }

    /**
     * @param array<int, string> $keywords
     */
    private function hasAny(string $normalizedText, array $keywords): bool
    {
        $padded = ' ' . trim($normalizedText) . ' ';
        foreach ($keywords as $kw) {
            if ($kw !== '' && str_contains($padded, trim($kw))) {
                return true;
            }
        }
        return false;
    }

    private function findDocByType(string $type): ?array
    {
        foreach ($this->corpus as $doc) {
            if (($doc['type'] ?? '') === $type) {
                return $doc;
            }
        }
        return null;
    }

    /**
     * @param array<int, array<string, mixed>> $courts
     * @return array<int, array<string, mixed>>
     */
    private function matchCourtsInQuery(string $qNorm, array $courts): array
    {
        $matched = [];
        foreach ($courts as $cDoc) {
            $nameNorm = $this->normalizeText($cDoc['title'] ?? '');
            $shortName = trim(preg_replace('/^(san cau long|san)\s+/u', '', $nameNorm) ?? $nameNorm);
            if ($nameNorm !== '' && (str_contains($qNorm, $nameNorm) || ($shortName !== '' && mb_strlen($shortName, 'UTF-8') >= 3 && str_contains($qNorm, $shortName)))) {
                $matched[] = $cDoc;
            }
        }
        return $matched;
    }

    /**
     * Tách từ tiếng Việt (giữ cả bản có dấu và không dấu để tăng độ phủ truy xuất).
     *
     * @return array<int, string>
     */
    private function tokenize(string $text): array
    {
        $lower = mb_strtolower($text, 'UTF-8');
        $clean = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $lower) ?? $lower;
        $parts = preg_split('/\s+/u', trim($clean), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $tokens = [];
        foreach ($parts as $w) {
            if (mb_strlen($w, 'UTF-8') < 2 || in_array($w, self::STOPWORDS, true)) {
                continue;
            }
            $tokens[] = $w;
            $ascii = $this->stripAccents($w);
            if ($ascii !== $w && $ascii !== '') {
                $tokens[] = $ascii;
            }
        }
        return $tokens;
    }

    private function stripAccents(string $str): string
    {
        $map = [
            'à' => 'a', 'á' => 'a', 'ạ' => 'a', 'ả' => 'a', 'ã' => 'a',
            'â' => 'a', 'ầ' => 'a', 'ấ' => 'a', 'ậ' => 'a', 'ẩ' => 'a', 'ẫ' => 'a',
            'ă' => 'a', 'ằ' => 'a', 'ắ' => 'a', 'ặ' => 'a', 'ẳ' => 'a', 'ẵ' => 'a',
            'è' => 'e', 'é' => 'e', 'ẹ' => 'e', 'ẻ' => 'e', 'ẽ' => 'e',
            'ê' => 'e', 'ề' => 'e', 'ế' => 'e', 'ệ' => 'e', 'ể' => 'e', 'ễ' => 'e',
            'ì' => 'i', 'í' => 'i', 'ị' => 'i', 'ỉ' => 'i', 'ĩ' => 'i',
            'ò' => 'o', 'ó' => 'o', 'ọ' => 'o', 'ỏ' => 'o', 'õ' => 'o',
            'ô' => 'o', 'ồ' => 'o', 'ố' => 'o', 'ộ' => 'o', 'ổ' => 'o', 'ỗ' => 'o',
            'ơ' => 'o', 'ờ' => 'o', 'ớ' => 'o', 'ợ' => 'o', 'ở' => 'o', 'ỡ' => 'o',
            'ù' => 'u', 'ú' => 'u', 'ụ' => 'u', 'ủ' => 'u', 'ũ' => 'u',
            'ư' => 'u', 'ừ' => 'u', 'ứ' => 'u', 'ự' => 'u', 'ử' => 'u', 'ữ' => 'u',
            'ỳ' => 'y', 'ý' => 'y', 'ỵ' => 'y', 'ỷ' => 'y', 'ỹ' => 'y',
            'đ' => 'd'
        ];
        return strtr($str, $map);
    }

    /**
     * @param array<int, string> $tokens
     * @return array<string, float>
     */
    private function toTfIdfVector(array $tokens): array
    {
        if (empty($tokens)) {
            return [];
        }
        $counts = array_count_values($tokens);
        $total = count($tokens);
        $vec = [];
        foreach ($counts as $term => $count) {
            if (isset($this->idf[$term])) {
                $tf = $count / $total;
                $vec[$term] = $tf * $this->idf[$term];
            }
        }
        return $vec;
    }

    /**
     * @param array<string, float> $a
     * @param array<string, float> $b
     */
    private function cosineSimilarity(array $a, array $b): float
    {
        if (empty($a) || empty($b)) {
            return 0.0;
        }
        $dot = 0.0;
        $normA = 0.0;
        $normB = 0.0;
        foreach ($a as $term => $val) {
            $normA += $val * $val;
            if (isset($b[$term])) {
                $dot += $val * $b[$term];
            }
        }
        foreach ($b as $val) {
            $normB += $val * $val;
        }
        $denom = sqrt($normA) * sqrt($normB);
        return $denom > 0 ? ($dot / $denom) : 0.0;
    }
}
