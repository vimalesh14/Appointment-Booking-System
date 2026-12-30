<?php
require __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Contact';
$activePage = 'contact';
$errors = [];
$values = ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $key => $value) {
        $values[$key] = field($key);
    }
    if (!validCsrf()) {
        $errors[] = 'Your session has expired. Please try again.';
    }
    if ($values['name'] === '' || strlen($values['name']) > 100) {
        $errors[] = 'Enter a valid name.';
    }
    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 150) {
        $errors[] = 'Enter a valid email address.';
    }
    if ($values['subject'] === '' || strlen($values['subject']) > 150) {
        $errors[] = 'Enter a subject.';
    }
    if ($values['message'] === '' || strlen($values['message']) > 2000) {
        $errors[] = 'Enter a message of up to 2,000 characters.';
    }

    if (!$errors) {
        try {
            $statement = database()->prepare('INSERT INTO contacts (name, email, subject, message) VALUES (?, ?, ?, ?)');
            $statement->execute([$values['name'], $values['email'], $values['subject'], $values['message']]);
            flash('Your message has been received successfully.');
            redirect('contact.php');
        } catch (Throwable $error) {
            logDatabaseError($error);
            $errors[] = 'We could not save your message. Please try again later.';
        }
    }
}

$success = takeFlash();
require __DIR__ . '/includes/header.php';
?>
<main class="container contact-main">
    <section class="contact-intro">
        <p class="eyebrow">Get in touch</p>
        <h1>Contact us</h1>
        <p>Questions about appointments or our clinic? Send us a message.</p>
    </section>
    <div class="contact-layout">
        <aside class="contact-details">
            <h2>Willow Clinic</h2>
            <p class="muted">For general appointment and clinic enquiries.</p>
            <div class="contact-hours">
                <h3>Opening hours</h3>
                <dl>
                    <div><dt>Monday – Saturday</dt><dd>9 AM – 5 PM</dd></div>
                    <div><dt>Sunday</dt><dd>Closed</dd></div>
                </dl>
            </div>
            <div class="contact-hours">
                <h3>Need an appointment?</h3>
                <a class="text-link" href="index.php#booking">Book online <span aria-hidden="true">→</span></a>
            </div>
        </aside>
        <form class="form-card contact-form" method="post" action="contact.php">
            <h2>Send a message</h2>
            <?php if ($success): ?><div class="notice success" role="status"><?= e($success) ?></div><?php endif; ?>
            <?php if ($errors): ?><div class="notice error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <div class="fields">
                <label>Full name<input name="name" autocomplete="name" maxlength="100" required value="<?= e($values['name']) ?>" placeholder="Your name"></label>
                <label>Email address<input type="email" name="email" autocomplete="email" maxlength="150" required value="<?= e($values['email']) ?>" placeholder="you@example.com"></label>
                <label class="full">Subject<input name="subject" maxlength="150" required value="<?= e($values['subject']) ?>" placeholder="What is your enquiry about?"></label>
                <label class="full">Message<textarea name="message" rows="6" maxlength="2000" required placeholder="Write your message"><?= e($values['message']) ?></textarea></label>
            </div>
            <p class="small muted">Please do not include medical records or confidential health information.</p>
            <button class="button" type="submit">Send message</button>
        </form>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
