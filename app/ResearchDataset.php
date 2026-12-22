<?php
declare(strict_types=1);

final class ResearchDataset
{
    public const VERDICTS = ['sufficient', 'insufficient', 'uncertain'];

    /**
     * Computes Cohen's Kappa for paired categorical labels.
     *
     * @param array<int, array{a:string, b:string}> $pairs
     * @return array{n:int, agreed:int, po:float, pe:float, kappa:float}
     */
    public static function cohensKappa(array $pairs): array
    {
        $n = count($pairs);
        if ($n === 0) {
            return ['n' => 0, 'agreed' => 0, 'po' => 0.0, 'pe' => 0.0, 'kappa' => 0.0];
        }

        $agreed = 0;
        $countsA = [];
        $countsB = [];
        foreach ($pairs as $pair) {
            $a = $pair['a'];
            $b = $pair['b'];
            if ($a === $b) {
                $agreed++;
            }
            $countsA[$a] = ($countsA[$a] ?? 0) + 1;
            $countsB[$b] = ($countsB[$b] ?? 0) + 1;
        }

        $po = $agreed / $n;
        $pe = 0.0;
        $categories = array_unique(array_merge(array_keys($countsA), array_keys($countsB)));
        foreach ($categories as $cat) {
            $pe += (($countsA[$cat] ?? 0) / $n) * (($countsB[$cat] ?? 0) / $n);
        }

        $denom = 1.0 - $pe;
        $kappa = $denom <= 1e-12 ? ($po >= 1.0 - 1e-12 ? 1.0 : 0.0) : ($po - $pe) / $denom;

        return [
            'n' => $n,
            'agreed' => $agreed,
            'po' => round($po, 4),
            'pe' => round($pe, 4),
            'kappa' => round($kappa, 4),
        ];
    }

    /**
     * Returns summary counts and reviewers who have recorded labels.
     */
    public static function overview(): array
    {
        $labeledAnalyses = (int)query('SELECT COUNT(DISTINCT analysis_id) FROM reviews')->fetchColumn();
        $totalLabels = (int)query('SELECT COUNT(*) FROM reviews')->fetchColumn();
        $experts = query(
            "SELECT u.id, u.name, u.role, COUNT(r.id) AS label_count
             FROM users u
             LEFT JOIN reviews r ON r.expert_id = u.id
             WHERE u.role IN ('expert', 'admin')
             GROUP BY u.id, u.name, u.role
             ORDER BY label_count DESC, u.name ASC"
        )->fetchAll();

        return [
            'labeled_analyses' => $labeledAnalyses,
            'total_labels' => $totalLabels,
            'experts' => $experts,
        ];
    }

    /**
     * Compares two experts' labels across shared (analysis_id, criterion) pairs.
     */
    public static function compareExperts(int $expertA, int $expertB): array
    {
        if ($expertA <= 0 || $expertB <= 0 || $expertA === $expertB) {
            return [
                'overall' => self::cohensKappa([]),
                'by_criterion' => [],
                'disagreements' => [],
            ];
        }

        $rows = query(
            'SELECT r1.analysis_id, r1.criterion, r1.verdict AS verdict_a, r1.note AS note_a,
                    r2.verdict AS verdict_b, r2.note AS note_b, d.title, d.sector
             FROM reviews r1
             JOIN reviews r2 ON r2.analysis_id = r1.analysis_id AND r2.criterion = r1.criterion
             JOIN analyses a ON a.id = r1.analysis_id
             JOIN documents d ON d.id = a.document_id
             WHERE r1.expert_id = ? AND r2.expert_id = ?
             ORDER BY r1.analysis_id DESC, r1.criterion ASC',
            [$expertA, $expertB]
        )->fetchAll();

        $allPairs = [];
        $grouped = [];
        $disagreements = [];
        $criteriaMap = [];
        foreach (Analyzer::criteria() as $c) {
            $criteriaMap[$c['key']] = $c['title'];
        }

        foreach ($rows as $row) {
            $pair = ['a' => (string)$row['verdict_a'], 'b' => (string)$row['verdict_b']];
            $allPairs[] = $pair;
            $grouped[$row['criterion']][] = $pair;
            if ($pair['a'] !== $pair['b']) {
                $disagreements[] = [
                    'analysis_id' => (int)$row['analysis_id'],
                    'title' => (string)$row['title'],
                    'sector' => (string)$row['sector'],
                    'criterion' => (string)$row['criterion'],
                    'criterion_title' => $criteriaMap[$row['criterion']] ?? (string)$row['criterion'],
                    'verdict_a' => $pair['a'],
                    'note_a' => (string)$row['note_a'],
                    'verdict_b' => $pair['b'],
                    'note_b' => (string)$row['note_b'],
                ];
            }
        }

        $byCriterion = [];
        foreach (Analyzer::criteria() as $c) {
            $key = $c['key'];
            $byCriterion[$key] = [
                'title' => $c['title'],
                'stats' => self::cohensKappa($grouped[$key] ?? []),
            ];
        }

        return [
            'overall' => self::cohensKappa($allPairs),
            'by_criterion' => $byCriterion,
            'disagreements' => $disagreements,
        ];
    }

    /**
     * Collects anonymized dataset rows (no user PII) for JSONL/CSV export.
     */
    public static function exportRecords(): array
    {
        $analyses = query(
            'SELECT a.id AS analysis_id, a.document_id, d.sector, a.content, a.score, a.model_version, a.result_json, a.created_at
             FROM analyses a
             JOIN documents d ON d.id = a.document_id
             WHERE EXISTS (SELECT 1 FROM reviews r WHERE r.analysis_id = a.id)
             ORDER BY a.id ASC'
        )->fetchAll();

        if (!$analyses) {
            return [];
        }

        $reviewsByAnalysis = [];
        $reviews = query(
            'SELECT analysis_id, expert_id, criterion, verdict, note, updated_at
             FROM reviews
             ORDER BY analysis_id ASC, criterion ASC, expert_id ASC'
        )->fetchAll();
        foreach ($reviews as $r) {
            $reviewsByAnalysis[(int)$r['analysis_id']][$r['criterion']][] = [
                'annotator_id' => (int)$r['expert_id'],
                'verdict' => (string)$r['verdict'],
                'note' => (string)$r['note'],
                'updated_at' => (string)$r['updated_at'],
            ];
        }

        $records = [];
        foreach ($analyses as $a) {
            $aid = (int)$a['analysis_id'];
            $decoded = json_decode((string)$a['result_json'], true);
            $criteriaResults = is_array($decoded['criteria'] ?? null) ? $decoded['criteria'] : [];
            $criteriaLabels = [];
            foreach (Analyzer::criteria() as $c) {
                $key = $c['key'];
                $criteriaLabels[$key] = [
                    'baseline_status' => (string)($criteriaResults[$key]['status'] ?? ''),
                    'evidence' => $criteriaResults[$key]['evidence'] ?? [],
                    'annotations' => $reviewsByAnalysis[$aid][$key] ?? [],
                ];
            }
            $records[] = [
                'analysis_id' => $aid,
                'document_id' => (int)$a['document_id'],
                'sector' => (string)$a['sector'],
                'model_version' => (string)$a['model_version'],
                'baseline_score' => (int)$a['score'],
                'created_at' => (string)$a['created_at'],
                'text' => (string)$a['content'],
                'criteria' => $criteriaLabels,
            ];
        }

        return $records;
    }

    public static function exportJsonl(): string
    {
        $lines = [];
        foreach (self::exportRecords() as $record) {
            $lines[] = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        }
        return $lines ? implode("\n", $lines) . "\n" : '';
    }

    public static function exportCsv(): string
    {
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, [
            'analysis_id',
            'document_id',
            'sector',
            'model_version',
            'baseline_score',
            'criterion',
            'baseline_status',
            'annotator_id',
            'verdict',
            'note',
            'text',
        ]);

        foreach (self::exportRecords() as $record) {
            foreach ($record['criteria'] as $criterion => $info) {
                if (!$info['annotations']) {
                    continue;
                }
                foreach ($info['annotations'] as $ann) {
                    fputcsv($stream, [
                        $record['analysis_id'],
                        $record['document_id'],
                        $record['sector'],
                        $record['model_version'],
                        $record['baseline_score'],
                        $criterion,
                        $info['baseline_status'],
                        $ann['annotator_id'],
                        $ann['verdict'],
                        $ann['note'],
                        $record['text'],
                    ]);
                }
            }
        }

        rewind($stream);
        $csv = (string)stream_get_contents($stream);
        fclose($stream);
        return $csv;
    }
}
