<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

$pageTitle = 'Contact';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrDie();
    $ipHash      = getVisitorIpHash();
    $lastAttempt = getLastContactAttempt($pdo, $ipHash);
    $secondsSinceLast = $lastAttempt !== null ? (time() - strtotime($lastAttempt)) : null;
    $isLimited = $secondsSinceLast !== null && $secondsSinceLast < CONTACT_RATE_LIMIT_SECONDS;

    if ($isLimited) {
        // Deliberately do NOT log another attempt here — logging while
        // already inside the window would keep pushing the lockout
        // forward every time someone clicks submit again.
        $_SESSION['contact_flash'] = [
            'type' => 'blocked',
            'wait' => max(1, CONTACT_RATE_LIMIT_SECONDS - $secondsSinceLast),
        ];
    } else {
        // This attempt is within its rights to be logged, regardless of
        // whether the fields below turn out to be valid — the rate
        // limiter cares about attempt frequency, not content.
        logContactAttempt($pdo, $ipHash);

        $name    = trim((string) ($_POST['name'] ?? ''));
        $email   = trim((string) ($_POST['email'] ?? ''));
        $message = trim((string) ($_POST['message'] ?? ''));

        $errors = validateContactInput($name, $email, $message);

        if (empty($errors)) {
            saveContactSubmission($pdo, $name, $email, $message, $ipHash);
            $_SESSION['contact_flash'] = ['type' => 'success'];
        } else {
            $_SESSION['contact_flash'] = [
                'type'   => 'error',
                'errors' => $errors,
                'old'    => ['name' => $name, 'email' => $email, 'message' => $message],
            ];
        }
    }

    // Post/Redirect/Get: prevents the browser from re-submitting the
    // form if the visitor refreshes the page after sending it.
    header('Location: ' . BASE_URL . '/contact.php');
    exit;
}

$flash = $_SESSION['contact_flash'] ?? null;
unset($_SESSION['contact_flash']);

$old    = $flash['old'] ?? ['name' => '', 'email' => '', 'message' => ''];
$errors = $flash['errors'] ?? [];

require __DIR__ . '/header.php';
?>

<section class="page-head wrap">
    <p class="hero__kicker">Get in touch</p>
    <h1 class="page-head__title">Contact</h1>
    <p class="page-head__lede">
        Have a project in mind, or just want to say hi? Send a message below.
    </p>
</section>

<section class="section wrap section--flush-top">

    <?php if ($flash && $flash['type'] === 'success'): ?>
        <div class="alert alert--success" role="status">
            <strong>Message sent.</strong> Thanks for reaching out — I'll get back to you soon.
        </div>
    <?php elseif ($flash && $flash['type'] === 'blocked'): ?>
        <div class="alert alert--warning" role="alert">
            <strong>Slow down a little.</strong>
            Please wait about <?= (int) $flash['wait'] ?> more second<?= ((int) $flash['wait'] === 1) ? '' : 's' ?> before sending another message.
        </div>
    <?php elseif ($flash && $flash['type'] === 'error'): ?>
        <div class="alert alert--error" role="alert">
            <strong>Please fix the following:</strong> check the highlighted fields below.
        </div>
    <?php endif; ?>

    <form method="post" action="<?= BASE_URL ?>/contact.php" class="contact-form" novalidate><?= csrfField() ?>
        <div class="form-field<?= isset($errors['name']) ? ' form-field--error' : '' ?>">
            <label for="name">Name</label>
            <input
                type="text"
                id="name"
                name="name"
                value="<?= h($old['name']) ?>"
                maxlength="100"
                required
            >
            <?php if (isset($errors['name'])): ?>
                <span class="form-field__error"><?= h($errors['name']) ?></span>
            <?php endif; ?>
        </div>

        <div class="form-field<?= isset($errors['email']) ? ' form-field--error' : '' ?>">
            <label for="email">Email</label>
            <input
                type="email"
                id="email"
                name="email"
                value="<?= h($old['email']) ?>"
                maxlength="150"
                required
            >
            <?php if (isset($errors['email'])): ?>
                <span class="form-field__error"><?= h($errors['email']) ?></span>
            <?php endif; ?>
        </div>

        <div class="form-field<?= isset($errors['message']) ? ' form-field--error' : '' ?>">
            <label for="message">Message</label>
            <textarea
                id="message"
                name="message"
                rows="6"
                maxlength="5000"
                required
            ><?= h($old['message']) ?></textarea>
            <?php if (isset($errors['message'])): ?>
                <span class="form-field__error"><?= h($errors['message']) ?></span>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn btn--primary btn--submit" id="contact-submit">Send message</button>
    </form>
</section>

<script>
(function () {
    var form   = document.querySelector('.contact-form');
    var button = document.getElementById('contact-submit');

    form.addEventListener('submit', function () {
        // Progressive enhancement only — the form still submits and
        // works fine with JS disabled. This just gives immediate
        // feedback that the click registered.
        button.disabled = true;
        button.textContent = 'Sending…';
    });
})();
</script>

<?php require __DIR__ . '/footer.php'; ?>
