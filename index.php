<?php
require __DIR__ . '/includes/bootstrap.php';

if (isset($_GET['availability'])) {
    header('Content-Type: application/json; charset=UTF-8');
    $doctorId = filter_var($_GET['doctor_id'] ?? '', FILTER_VALIDATE_INT);
    $date = isset($_GET['date']) && is_string($_GET['date']) ? $_GET['date'] : '';
    try {
        echo json_encode(['slots' => $doctorId && $doctorId > 0 ? availableSlots(database(), $doctorId, $date) : []]);
    } catch (Throwable $error) {
        logDatabaseError($error);
        http_response_code(503);
        echo json_encode(['error' => 'Availability is temporarily unavailable.']);
    }
    exit;
}

$pageTitle = 'Home';
$activePage = 'home';
$errors = [];
$doctorList = [];
$databaseReady = true;
$selectedDoctor = filter_var($_GET['doctor'] ?? '', FILTER_VALIDATE_INT) ?: 0;
$values = [
    'patient_name' => '',
    'email' => '',
    'phone' => '',
    'doctor_id' => (string) $selectedDoctor,
    'appointment_date' => '',
    'appointment_time' => '',
];

try {
    $pdo = database();
    $doctorList = doctors($pdo);
} catch (Throwable $error) {
    $databaseReady = false;
    logDatabaseError($error);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $key => $value) {
        $values[$key] = field($key);
    }

    if (!validCsrf()) {
        $errors[] = 'Your session has expired. Please try again.';
    }
    if (!$databaseReady) {
        $errors[] = 'Booking is currently unavailable.';
    }
    if ($values['patient_name'] === '' || strlen($values['patient_name']) > 100) {
        $errors[] = 'Enter a valid patient name.';
    }
    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 150) {
        $errors[] = 'Enter a valid email address.';
    }
    $digits = preg_replace('/\D/', '', $values['phone']);
    if (!preg_match('/^\+?[0-9][0-9 -]{7,19}$/D', $values['phone']) || strlen($digits) < 8 || strlen($digits) > 15) {
        $errors[] = 'Enter a valid phone number.';
    }
    $doctorId = filter_var($values['doctor_id'], FILTER_VALIDATE_INT);
    if (!$doctorId || $doctorId < 1) {
        $errors[] = 'Please select a doctor.';
    }
    if (!availableDate($values['appointment_date'])) {
        $errors[] = 'Choose a date from today to the next 60 days, excluding Sundays.';
    }

    if (!$errors) {
        try {
            $slots = availableSlots($pdo, $doctorId, $values['appointment_date']);
            if (!in_array($values['appointment_time'], array_column($slots, 'value'), true)) {
                $errors[] = 'That time is unavailable. Please choose another slot.';
            } else {
                $reference = 'WC-' . strtoupper(bin2hex(random_bytes(8)));
                $statement = $pdo->prepare('INSERT INTO appointments (reference, doctor_id, patient_name, email, phone, appointment_date, appointment_time) VALUES (?, ?, ?, ?, ?, ?, ?)');
                $statement->execute([$reference, $doctorId, $values['patient_name'], $values['email'], $values['phone'], $values['appointment_date'], $values['appointment_time']]);
                flash('Appointment booked successfully. Your reference number is ' . $reference . '.');
                redirect('index.php#booking');
            }
        } catch (PDOException $error) {
            if ($error->getCode() === '23000' && ($error->errorInfo[1] ?? null) === 1062) {
                $errors[] = 'The selected time is no longer available. Please choose another slot.';
            } else {
                logDatabaseError($error);
                $errors[] = 'We could not save your appointment. Please try again.';
            }
        }
    }
}

$initialSlots = [];
if ($databaseReady && $values['doctor_id'] !== '' && availableDate($values['appointment_date'])) {
    try {
        $initialSlots = availableSlots($pdo, (int) $values['doctor_id'], $values['appointment_date']);
    } catch (Throwable $error) {
        logDatabaseError($error);
    }
}
$success = takeFlash();
require __DIR__ . '/includes/header.php';
?>
<main class="container">
    <section class="intro">
        <div class="intro-copy">
            <p class="eyebrow">Doctor appointments</p>
            <h1>Book your next<br class="desktop-break"> doctor visit.</h1>
            <p>Find a doctor, choose a convenient time and book your appointment online.</p>
            <a class="button" href="#booking">Book an appointment</a>
        </div>
        <div class="clinic-hours">
            <h2>Clinic hours</h2>
            <dl>
                <div><dt>Monday – Saturday</dt><dd>9 AM – 5 PM</dd></div>
                <div><dt>Sunday</dt><dd>Closed</dd></div>
            </dl>
            <a href="contact.php">Have a question? Contact us</a>
        </div>
    </section>
    <section class="section" id="doctors">
        <div class="section-heading">
            <h2>Our doctors</h2>
            <p>Choose a specialist for your appointment.</p>
        </div>
        <?php if (!$databaseReady): ?>
            <div class="notice" role="status">The doctor directory is temporarily unavailable. Please check the database connection.</div>
        <?php elseif (!$doctorList): ?>
            <div class="notice">No doctors are currently listed.</div>
        <?php else: ?>
            <div class="doctor-grid">
                <?php foreach ($doctorList as $doctor): ?>
                    <article class="doctor-card">
                        <div class="doctor-info">
                            <p class="specialty"><?= e($doctor['specialty']) ?></p>
                            <h3><?= e($doctor['name']) ?></h3>
                            <p class="muted"><?= e($doctor['qualification']) ?></p>
                        </div>
                        <div class="doctor-bottom">
                            <p>Mon–Sat · <?= e(readableTime($doctor['start_time'])) ?>–<?= e(readableTime($doctor['end_time'])) ?></p>
                            <a class="text-link choose-doctor" data-doctor="<?= e($doctor['id']) ?>" href="index.php?doctor=<?= e($doctor['id']) ?>#booking">Book visit <span aria-hidden="true">→</span></a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
    <section class="booking section" id="booking">
        <div class="booking-copy">
            <h2>Book an appointment</h2>
            <p>Fill in your details and select an available doctor, date and time.</p>
            <ol class="steps">
                <li>Select a doctor</li>
                <li>Choose a date and time</li>
                <li>Confirm your booking</li>
            </ol>
            <p class="small muted">Each appointment lasts 30 minutes.</p>
        </div>
        <form class="form-card" id="booking-form" method="post" action="index.php#booking">
            <?php if ($success): ?><div class="notice success" role="status"><?= e($success) ?></div><?php endif; ?>
            <?php if ($errors): ?><div class="notice error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <div class="fields">
                <label class="full">Patient name<input name="patient_name" autocomplete="name" value="<?= e($values['patient_name']) ?>" maxlength="100" required placeholder="Enter your full name"></label>
                <label>Email address<input type="email" name="email" autocomplete="email" value="<?= e($values['email']) ?>" maxlength="150" required placeholder="you@example.com"></label>
                <label>Phone number<input type="tel" name="phone" autocomplete="tel" value="<?= e($values['phone']) ?>" maxlength="20" required placeholder="Your phone number"></label>
                <label class="full">Doctor
                    <select name="doctor_id" id="doctor" required>
                        <option value="">Select a doctor</option>
                        <?php foreach ($doctorList as $doctor): ?>
                        <option value="<?= e($doctor['id']) ?>" <?= (string)$doctor['id'] === $values['doctor_id'] ? 'selected' : '' ?>><?= e($doctor['name'] . ' — ' . $doctor['specialty']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Appointment date<input type="date" id="appointment-date" name="appointment_date" value="<?= e($values['appointment_date']) ?>" min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+60 days')) ?>" required></label>
                <label>Appointment time
                    <select name="appointment_time" id="appointment-time" required>
                        <option value="">Select a time</option>
                        <?php foreach ($initialSlots as $slot): ?>
                        <option value="<?= e($slot['value']) ?>" <?= $values['appointment_time'] === $slot['value'] ? 'selected' : '' ?>><?= e($slot['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
            <p class="small muted" id="slot-status" aria-live="polite">Select a doctor and date to see available times.</p>
            <noscript><p class="small">Enable JavaScript to load available appointment times.</p></noscript>
            <button class="button" type="submit" <?= !$databaseReady || !$doctorList ? 'disabled' : '' ?>>Confirm appointment</button>
        </form>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
