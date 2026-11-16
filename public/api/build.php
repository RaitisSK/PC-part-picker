<?php
declare(strict_types=1);
require __DIR__ . '/../../src/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

function respond(int $code, array $data): never
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Atbilde ar atjaunotu komplektācijas paneļa HTML (to renderē tā pati PHP funkcija, kas lapu). */
function panel_reply(array $extra = []): never
{
    $view = BuildView::make(Draft::parts());
    ob_start();
    render_build_panel($view, Draft::get());
    respond(200, ['ok' => true, 'html' => (string) ob_get_clean(), 'status' => $view['engine']['status']] + $extra);
}

/** Saglabāt un kopīgot drīkst tikai ar apstiprinātu e-pastu. */
function requireVerified(array $user): void
{
    if (!Auth::isVerified($user)) {
        respond(403, ['error' => 'Apstiprini e-pastu, lai saglabātu un kopīgotu komplektācijas.']);
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['error' => 'Metode nav atļauta.']);
}
$user = Auth::user();
if ($user === null) {
    respond(401, ['error' => 'Pieslēdzies, lai turpinātu.']);
}
if (!Auth::checkCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    respond(403, ['error' => 'Sesija beigusies, pārlādē lapu.']);
}
$in = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($in)) {
    respond(400, ['error' => 'Nederīgs pieprasījums.']);
}

try {
    switch ($in['action'] ?? '') {
        case 'add':   // katalogs: serveris izvēlas slotu pēc kategorijas
            $c = ComponentRepository::find((int) ($in['component_id'] ?? 0));
            if ($c === null) {
                respond(404, ['error' => 'Detaļa nav atrasta.']);
            }
            Draft::setPart(Draft::slotFor((string) $c['category_slug'], Draft::get()['parts']), (int) $c['id']);
            panel_reply();

        case 'set':   // konkrēts slots
            $slot = (string) ($in['slot'] ?? '');
            $c = ComponentRepository::find((int) ($in['component_id'] ?? 0));
            if ($c === null || !Draft::slotAccepts($slot, (string) $c['category_slug'])) {
                respond(422, ['error' => 'Šī detaļa neder šim slotam.']);
            }
            Draft::setPart($slot, (int) $c['id']);
            panel_reply();

        case 'remove':
            Draft::removePart((string) ($in['slot'] ?? ''));
            panel_reply();

        case 'meta':
            Draft::setMeta(array_intersect_key($in, array_flip(['name', 'tag', 'description', 'budget'])));
            panel_reply();

        case 'save':
            requireVerified($user);
            $id = BuildRepository::save((int) $user['id'], Draft::get());
            $saved = BuildRepository::find($id, (int) $user['id']);
            Draft::replace(['build_id' => $id, 'saved_at' => $saved['updated_at']] + Draft::get());
            panel_reply(['message' => 'Komplektācija saglabāta.', 'build_id' => $id]);

        case 'share':   // build_id nav norādīts -> kopīgo tekošo melnrakstu (vispirms to saglabājot)
            requireVerified($user);
            $bid = isset($in['build_id']) ? (int) $in['build_id'] : null;
            if ($bid === null) {
                $bid = BuildRepository::save((int) $user['id'], Draft::get());
                $saved = BuildRepository::find($bid, (int) $user['id']);
                Draft::replace(['build_id' => $bid, 'saved_at' => $saved['updated_at']] + Draft::get());
            }
            $token = BuildRepository::share($bid, (int) $user['id']);
            if ($token === null) {
                respond(404, ['error' => 'Komplektācija nav atrasta.']);
            }
            respond(200, ['ok' => true, 'url' => url('share.php?t=' . $token)]);

        case 'duplicate':
            $copy = BuildRepository::duplicate((int) ($in['build_id'] ?? 0), (int) $user['id']);
            $copy === null ? respond(404, ['error' => 'Komplektācija nav atrasta.']) : respond(200, ['ok' => true, 'build_id' => $copy]);

        case 'delete':
            if (!BuildRepository::delete((int) ($in['build_id'] ?? 0), (int) $user['id'])) {
                respond(404, ['error' => 'Komplektācija nav atrasta.']);
            }
            if ((int) (Draft::get()['build_id'] ?? 0) === (int) $in['build_id']) {
                Draft::reset();
            }
            respond(200, ['ok' => true]);

        default:
            respond(400, ['error' => 'Nezināma darbība.']);
    }
} catch (InvalidArgumentException $ex) {
    respond(422, ['error' => 'Nederīgi dati.']);
}
