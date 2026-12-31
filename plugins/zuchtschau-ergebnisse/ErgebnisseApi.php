<?php
// zuchtschau-ergebnisse/ErgebnisseApi.php

namespace Plugin\ZuchtschauErgebnisse;

use App\Controllers\JsonApiController;
use App\Database;
use PDO;

/**
 * Ergebnisse eines Pferdes in der JSON-API des Kerns (ab Kern 0.9.5,
 * Framework docs/plugin-development.md, "Adressen in der JSON-API").
 *
 * Eigene Datei, die nur Plugin::apiRoutes() lädt: Ältere Kerne rufen diese
 * Methode nicht auf, und JsonApiController gibt es dort zum Teil noch nicht.
 *
 * Das Recht horses.view hat der Kern geprüft, bevor forHorse() läuft. Ausgegeben wird, was auch Plugin::addDetailSection() öffentlich
 * zeigt - nicht mehr.
 */
class ErgebnisseApi extends JsonApiController {

    /** GET /api/v1/addons/zuchtschau-ergebnisse/horses/{id}/results */
    public function forHorse(int $id): void {
        $this->requirePublishedHorse($id);

        $db = Database::getInstance();
        $stmt = $db->prepare(
            'SELECT id, event_name, event_date, category, score, placement, judge, `comment`
             FROM `plugin_zuchtschau_ergebnisse`
             WHERE horse_id = ?
             ORDER BY event_date DESC, id DESC'
        );
        $stmt->execute([$id]);
        $ergebnisse = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $db->prepare(
            'SELECT t.ergebnis_id, t.bezeichnung AS name, t.wertung AS rating, t.note AS score,
                    t.platzierung AS placement, t.distanz AS distance, t.zeit AS time
             FROM `plugin_zuchtschau_teilwertungen` t
             JOIN `plugin_zuchtschau_ergebnisse` e ON e.id = t.ergebnis_id
             WHERE e.horse_id = ?
             ORDER BY t.id ASC'
        );
        $stmt->execute([$id]);
        $teile = $stmt->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_ASSOC);

        $this->respondJson(['data' => array_map(static fn(array $ergebnis): array => [
            'id' => (int) $ergebnis['id'],
            'event_name' => $ergebnis['event_name'],
            'event_date' => $ergebnis['event_date'],
            'category' => $ergebnis['category'],
            'score' => $ergebnis['score'],
            'placement' => $ergebnis['placement'],
            'judge' => $ergebnis['judge'],
            'comment' => $ergebnis['comment'],
            'parts' => $teile[$ergebnis['id']] ?? [],
        ], $ergebnisse)]);
    }
}
