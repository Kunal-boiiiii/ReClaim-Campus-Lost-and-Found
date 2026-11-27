<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

requireLogin();

$user = currentUser();
$pageTitle = 'Report an Item — ReClaim';
$activePage = 'report.php';

$errors = [];
$title = '';
$type = $_GET['type'] ?? 'lost';
if (!in_array($type, ['lost', 'found'], true)) {
    $type = 'lost';
}
$category = '';
$description = '';
$location = '';
$itemDate = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your session token expired. Please try submitting the report again.';
    }

    $title = trim($_POST['title'] ?? '');
    $type = $_POST['type'] ?? '';
    $category = $_POST['category'] ?? '';
    $description = trim($_POST['description'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $itemDate = trim($_POST['item_date'] ?? '');

    if ($title === '' || mb_strlen($title) < 3 || mb_strlen($title) > 150) {
        $errors[] = 'Item name must be between 3 and 150 characters.';
    }

    if (!in_array($type, ['lost', 'found'], true)) {
        $errors[] = 'Please select whether the item was Lost or Found.';
    }

    if (!in_array($category, getCategories(), true)) {
        $errors[] = 'Please select a valid category.';
    }

    if ($description === '' || mb_strlen($description) < 10) {
        $errors[] = 'Please provide a helpful description (at least 10 characters).';
    }

    if ($location === '' || mb_strlen($location) < 3 || mb_strlen($location) > 150) {
        $errors[] = 'Please specify the campus location (between 3 and 150 characters).';
    }

    $parsedDate = DateTime::createFromFormat('Y-m-d', $itemDate);
    if (!$parsedDate || $parsedDate->format('Y-m-d') !== $itemDate) {
        $errors[] = 'Please enter a valid date.';
    } elseif ($itemDate > date('Y-m-d')) {
        $errors[] = 'The date cannot be in the future.';
    }

    // Optional image upload validation
    $uploadedFilename = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['image'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Image upload failed (error code ' . (int) $file['error'] . '). Please try another file.';
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Uploaded image must be 2 MB or smaller.';
        } else {
            $allowedMimeToExt = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
                'image/gif'  => 'gif',
            ];

            $detectedMime = null;
            if (function_exists('finfo_open')) {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                if ($finfo) {
                    $detectedMime = finfo_file($finfo, $file['tmp_name']);
                    finfo_close($finfo);
                }
            }
            if (!$detectedMime && function_exists('getimagesize')) {
                $imgInfo = @getimagesize($file['tmp_name']);
                $detectedMime = $imgInfo['mime'] ?? null;
            }

            if (!$detectedMime || !isset($allowedMimeToExt[$detectedMime])) {
                $errors[] = 'Only JPG, PNG, WEBP, and GIF images are allowed.';
            } elseif (empty($errors)) {
                $uploadDir = __DIR__ . '/uploads';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $safeExt = $allowedMimeToExt[$detectedMime];
                $uploadedFilename = 'item_' . bin2hex(random_bytes(8)) . '.' . $safeExt;
                $destination = $uploadDir . '/' . $uploadedFilename;

                if (!move_uploaded_file($file['tmp_name'], $destination)) {
                    $errors[] = 'Could not save the uploaded image. Check folder permissions.';
                    $uploadedFilename = null;
                }
            }
        }
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO items (user_id, title, type, category, description, location, item_date, image, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                (int) $user['id'],
                $title,
                $type,
                $category,
                $description,
                $location,
                $itemDate,
                $uploadedFilename,
                'pending',
            ]);

            setFlash('success', 'Your item report has been submitted and is currently Pending administrator approval.');
            redirect('dashboard.php');
        } catch (Throwable $e) {
            if ($uploadedFilename && is_file(__DIR__ . '/uploads/' . $uploadedFilename)) {
                @unlink(__DIR__ . '/uploads/' . $uploadedFilename);
            }
            $errors[] = 'Failed to save your report. Please try again.';
        }
    } elseif ($uploadedFilename && is_file(__DIR__ . '/uploads/' . $uploadedFilename)) {
        @unlink(__DIR__ . '/uploads/' . $uploadedFilename);
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-section">
    <div class="container narrow-container">
        <div class="page-header-row">
            <div>
                <span class="section-kicker">Submit a Listing</span>
                <h1>Report a Lost or Found Item</h1>
                <p class="page-subtitle">Provide accurate details so the campus community and administrators can verify and match the belonging quickly.</p>
            </div>
        </div>

        <div class="panel form-panel">
            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <div class="alert-content">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <ul class="error-list">
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <form action="report.php" method="POST" enctype="multipart/form-data" class="form-stack">
                <?= csrfField() ?>

                <div class="form-group">
                    <label>Report Type <span class="required">*</span></label>
                    <div class="type-selector">
                        <label class="type-option">
                            <input type="radio" name="type" value="lost" <?= $type === 'lost' ? 'checked' : '' ?> required>
                            <span class="type-card">
                                <i class="fa-solid fa-circle-question"></i>
                                <strong>Lost Item</strong>
                                <small>I misplaced something on campus</small>
                            </span>
                        </label>
                        <label class="type-option">
                            <input type="radio" name="type" value="found" <?= $type === 'found' ? 'checked' : '' ?> required>
                            <span class="type-card">
                                <i class="fa-solid fa-hand-holding-hand"></i>
                                <strong>Found Item</strong>
                                <small>I found someone's belonging</small>
                            </span>
                        </label>
                    </div>
                </div>

                <div class="form-row-2">
                    <div class="form-group">
                        <label for="title">Item Name <span class="required">*</span></label>
                        <input
                            type="text"
                            id="title"
                            name="title"
                            value="<?= e($title) ?>"
                            placeholder="e.g. Black Dell Laptop Charger"
                            required
                            minlength="3"
                            maxlength="150"
                        >
                    </div>

                    <div class="form-group">
                        <label for="category">Category <span class="required">*</span></label>
                        <select id="category" name="category" required>
                            <option value="">-- Select Category --</option>
                            <?php foreach (getCategories() as $cat): ?>
                                <option value="<?= e($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>>
                                    <?= e($cat) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row-2">
                    <div class="form-group">
                        <label for="location">Campus Location <span class="required">*</span></label>
                        <input
                            type="text"
                            id="location"
                            name="location"
                            value="<?= e($location) ?>"
                            placeholder="e.g. Central Library - 2nd Floor"
                            required
                            minlength="3"
                            maxlength="150"
                        >
                    </div>

                    <div class="form-group">
                        <label for="item_date">Date Lost / Found <span class="required">*</span></label>
                        <input
                            type="date"
                            id="item_date"
                            name="item_date"
                            value="<?= e($itemDate) ?>"
                            max="<?= date('Y-m-d') ?>"
                            required
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label for="description">Detailed Description <span class="required">*</span></label>
                    <textarea
                        id="description"
                        name="description"
                        rows="4"
                        placeholder="Describe color, brand, unique marks, stickers, or accessories (avoid sharing sensitive personal numbers publicly)..."
                        required
                        minlength="10"
                    ><?= e($description) ?></textarea>
                </div>

                <div class="form-group">
                    <label for="image">Item Photograph <span class="optional">(Optional, max 2 MB — JPG, PNG, WEBP, GIF)</span></label>
                    <div class="file-upload-box" id="fileUploadBox">
                        <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
                        <div class="file-upload-prompt">
                            <i class="fa-regular fa-image"></i>
                            <span id="fileNameLabel">Choose an image file or drag &amp; drop here</span>
                            <small>Adding a photo helps owners identify their belonging faster.</small>
                        </div>
                        <img id="imagePreview" class="image-preview hidden" alt="Selected item preview">
                    </div>
                </div>

                <div class="info-note">
                    <i class="fa-solid fa-circle-info"></i>
                    <span>All newly submitted reports enter <strong>Pending</strong> review and appear publicly on Browse Items once approved by a campus administrator.</span>
                </div>

                <div class="form-actions">
                    <a href="dashboard.php" class="btn btn-ghost">Cancel</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-paper-plane"></i> Submit Item Report
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
