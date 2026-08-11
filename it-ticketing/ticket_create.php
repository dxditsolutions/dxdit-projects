<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

$user = current_user();
$categories = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $subject = trim($_POST['subject'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $priority = $_POST['priority'] ?? 'medie';

    if (!in_array($priority, ['scazuta', 'medie', 'ridicata', 'urgenta'], true)) {
        $priority = 'medie';
    }

    if ($subject === '' || $description === '') {
        $error = 'Completeaza subiectul si descrierea problemei.';
    } else {
        $attachmentName = null;

        if (!empty($_FILES['attachment']['name'])) {
            $file = $_FILES['attachment'];
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $error = 'Eroare la incarcarea fisierului.';
            } elseif ($file['size'] > UPLOAD_MAX_SIZE) {
                $error = 'Fisierul depaseste dimensiunea maxima de 5MB.';
            } else {
                $allowed = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'txt', 'log', 'zip', 'docx', 'xlsx'];
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, $allowed, true)) {
                    $error = 'Tip de fisier neacceptat.';
                } else {
                    $attachmentName = uniqid('att_', true) . '.' . $ext;
                    if (!is_dir(UPLOAD_DIR)) {
                        mkdir(UPLOAD_DIR, 0755, true);
                    }
                    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $attachmentName)) {
                        $error = 'Nu s-a putut salva fisierul atasat.';
                        $attachmentName = null;
                    }
                }
            }
        }

        if (!$error) {
            $stmt = $pdo->prepare('INSERT INTO tickets (user_id, category_id, subject, description, priority, attachment) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                $user['id'],
                $categoryId ?: null,
                $subject,
                $description,
                $priority,
                $attachmentName,
            ]);
            $newId = (int) $pdo->lastInsertId();
            flash('success', 'Tichetul #' . $newId . ' a fost creat cu succes.');
            redirect(APP_URL . '/ticket_view.php?id=' . $newId);
        }
    }
}

$pageTitle = 'Tichet nou';
require_once __DIR__ . '/includes/header.php';
?>

<div class="form-card fade-in">
    <?php if ($error): ?>
        <div class="alert alert-error shake"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="ticket-form">
        <?= csrf_field() ?>

        <div class="form-group">
            <label for="subject">Subiect</label>
            <input type="text" id="subject" name="subject" maxlength="200" required
                   value="<?= e($_POST['subject'] ?? '') ?>" placeholder="Ex: Nu functioneaza imprimanta de la etajul 2">
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="category_id">Categorie</label>
                <select id="category_id" name="category_id">
                    <option value="">Alege categoria</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="priority">Prioritate</label>
                <select id="priority" name="priority">
                    <?php foreach (['scazuta', 'medie', 'ridicata', 'urgenta'] as $p): ?>
                        <option value="<?= $p ?>" <?= ($_POST['priority'] ?? 'medie') === $p ? 'selected' : '' ?>><?= priority_label($p) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="description">Descriere detaliata</label>
            <textarea id="description" name="description" rows="6" required
                      placeholder="Descrie problema cat mai detaliat: ce ai facut, ce ai observat, mesaje de eroare etc."><?= e($_POST['description'] ?? '') ?></textarea>
        </div>

        <div class="form-group">
            <label for="attachment">Atasament (optional)</label>
            <input type="file" id="attachment" name="attachment">
            <small class="form-hint">Poze, capturi de ecran, documente. Maxim 5MB.</small>
        </div>

        <div class="form-actions">
            <a href="<?= APP_URL ?>/dashboard.php" class="btn btn-ghost">Anuleaza</a>
            <button type="submit" class="btn btn-primary">Trimite tichetul</button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
